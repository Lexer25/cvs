<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Диспетчер рекламы.
 *
 * Алгоритм (по ТЗ "Менеджер рекламы" + "Мьютекс табло"):
 *  1. Проверить мьютекс табло. Если табло занято сообщением CVS - ничего не
 *     выводить, отметить прерывание в журнале.
 *  2. Как только мьютекс исчез - повторить последний рекламный текст.
 *  3. Иначе выбрать следующую активную задачу расписания (циклический
 *     перебор по ID) и вывести её текст на время Duration.
 *  4. Если активных задач нет - очистить табло.
 *
 * Состояние показа хранится в кэше, поэтому перезапуск процесса не сбрасывает
 * расписание. Журнал ведётся в AD_LOG.
 *
 * @package    adtablo
 * @category   Dispatcher
 */
class Adtablo_Dispatcher
{
	/** @var integer|NULL */
	protected $_tablo_id = NULL;

	/** @var resource|NULL */
	protected $_lock = NULL;

	/** @var string */
	protected $_lock_file;

	/** @var array|NULL результат последнего тика */
	public $last_result = NULL;

	/**
	 * @param integer|NULL $tablo_id ограничить работу одним табло
	 */
	public function __construct($tablo_id = NULL)
	{
		$this->_tablo_id  = $tablo_id ? (int) $tablo_id : NULL;
		$this->_lock_file = APPPATH.'cache/adtablo.lock';
	}

	/**
	 * Запуск цикла диспетчера.
	 *
	 * @param  boolean $once один тик и выход
	 * @return integer код возврата
	 */
	public function run($once = FALSE)
	{
		if ( ! Adtablo_Schema::installed())
		{
			fwrite(STDERR, "AdTablo: таблицы модуля не созданы. Откройте adtablo/install.\n");
			return 2;
		}

		if ( ! $this->lock())
		{
			fwrite(STDERR, "AdTablo: диспетчер уже запущен (lock ".$this->_lock_file.").\n");
			return 3;
		}

		$this->heartbeat('start');

		while (TRUE)
		{
			$started = microtime(TRUE);

			try
			{
				$result = $this->tick();
			}
			catch (Exception $e)
			{
				Adtablo_Dispatcher::log_error('тик: '.$e->getMessage());
				$result = array('error' => $e->getMessage());
			}

			$this->last_result = $result;

			if ($once)
			{
				$this->unlock();
				return 0;
			}

			try
			{
				$runtime = Adtablo_Settings::runtime();
			}
			catch (Exception $e)
			{
				Adtablo_Dispatcher::log_error('настройки: '.$e->getMessage());
				sleep(5);
				continue;
			}

			$interval = max(1, (int) $runtime['CheckInterval']);
			$elapsed  = microtime(TRUE) - $started;
			$sleep    = $interval - $elapsed;

			if ($sleep > 0)
			{
				usleep((int) ($sleep * 1000000));
			}
		}
	}

	/**
	 * Один проход по всем табло.
	 *
	 * @return array
	 */
	public function tick()
	{
		// В долгоживущем процессе настройки могли измениться через интерфейс.
		Adtablo_Settings::reset();

		$runtime = Adtablo_Settings::runtime();
		$ids     = $this->tablo_ids($runtime);
		$result  = array('time' => date('Y-m-d H:i:s'), 'tablos' => array());

		foreach ($ids as $id_tablo)
		{
			try
			{
				$result['tablos'][$id_tablo] = $this->tick_tablo($id_tablo, $runtime);
			}
			catch (Exception $e)
			{
				Adtablo_Dispatcher::log_error('табло '.$id_tablo.': '.$e->getMessage());
				$result['tablos'][$id_tablo] = array(
					'status' => 'error',
					'error'  => $e->getMessage(),
				);
			}
		}

		$this->heartbeat('tick', $result);

		return $result;
	}

	/**
	 * Обработка одного табло.
	 *
	 * @param  integer $id_tablo
	 * @param  array   $runtime
	 * @return array
	 */
	protected function tick_tablo($id_tablo, array $runtime)
	{
		$now   = time();
		$state = $this->load_state($id_tablo);

		// Пауза после ошибки связи с табло, чтобы не спамить журнал и сеть.
		if ( ! empty($state['retry_at']) AND $now < $state['retry_at'])
		{
			return array(
				'status'   => 'retry',
				'error'    => $state['error'],
				'retry_in' => $state['retry_at'] - $now,
			);
		}

		if ( ! $runtime['Enabled'])
		{
			if ( ! empty($state['task_id']) OR empty($state['cleared']))
			{
				if ( ! $this->clear_screen($id_tablo, $runtime))
				{
					return array('status' => 'retry', 'message' => 'очистка табло отложена');
				}
			}

			$state = $this->default_state();
			$state['cleared'] = 1;
			$state['status']  = 'disabled';
			$this->save_state($id_tablo, $state);

			return array('status' => 'disabled', 'message' => 'реклама выключена в настройках');
		}

		// 1. Табло занято сообщением CVS.
		if (Adtablo_Mutex::busy($id_tablo))
		{
			if ( ! empty($state['task_id']) AND empty($state['suspended']))
			{
				if ( ! empty($state['log_id']))
				{
					Adtablo_Log::interrupt($state['log_id'], $now);
				}

				$state['suspended']       = 1;
				$state['needs_redisplay'] = 1;
				$state['ends_at']         = 0;
				$state['status']          = 'busy';
				$state['updated_at']      = $now;
				$this->save_state($id_tablo, $state);
			}

			return array(
				'status'  => 'busy',
				'mutex'   => Adtablo_Mutex::name($id_tablo),
				'message' => 'табло занято сообщением CVS',
			);
		}

		$active = Adtablo_Tasks::active_for($id_tablo, $now);

		// Задачи без текста не участвуют в показе.
		$active = array_values(array_filter($active, array('Adtablo_Dispatcher', 'has_message')));

		$current = NULL;

		foreach ($active as $task)
		{
			if ( ! empty($state['task_id']) AND $task['ID'] == $state['task_id'])
			{
				$current = $task;
				break;
			}
		}

		// 2. Текущий показ ещё не закончился.
		if (empty($state['needs_redisplay']) AND $current AND $now < $state['ends_at'])
		{
			$state['status']     = 'waiting';
			$state['updated_at'] = $now;
			$this->save_state($id_tablo, $state);

			return array(
				'status'    => 'waiting',
				'task_id'   => $current['ID'],
				'text'      => $state['text'] ? $state['text'] : $current['TEXT'],
				'ends_in'   => max(0, $state['ends_at'] - $now),
				'ends_at'   => date('H:i:s', $state['ends_at']),
			);
		}

		// 3. Показ был прерван событием CVS - повторяем последний текст.
		if ( ! empty($state['needs_redisplay']) AND $current)
		{
			return $this->show($id_tablo, $current, $runtime, $now, TRUE);
		}

		// 4. Нет активных задач - очистить табло.
		if (empty($active))
		{
			if ( ! empty($state['task_id']) OR empty($state['cleared']))
			{
				if ( ! $this->clear_screen($id_tablo, $runtime))
				{
					return array('status' => 'retry', 'message' => 'очистка табло отложена');
				}
			}

			$state = $this->default_state();
			$state['cleared']    = 1;
			$state['status']     = 'idle';
			$state['updated_at'] = $now;
			$this->save_state($id_tablo, $state);

			return array('status' => 'idle', 'message' => 'нет активных задач');
		}

		// 5. Следующая задача по кругу.
		$next = $this->pick_next($active, Arr::get($state, 'task_id'));

		return $this->show($id_tablo, $next, $runtime, $now, FALSE);
	}

	/**
	 * Вывести текст задачи на табло.
	 *
	 * @param  integer  $id_tablo
	 * @param  array    $task
	 * @param  array    $runtime
	 * @param  integer  $now
	 * @param  boolean  $resume повторный показ после мьютекса
	 * @return array
	 */
	protected function show($id_tablo, array $task, array $runtime, $now, $resume = FALSE)
	{
		$message = Adtablo_Messages::find($task['ID_MESS']);

		if ($message === NULL)
		{
			return array('status' => 'error', 'error' => 'текст #'.$task['ID_MESS'].' не найден');
		}

		$max = (int) Kohana::$config->load('adtablo')->get('max_text_length', 240);

		// Объявление состоит из двух строк, у каждой свой режим и параметры.
		$lines_data = Adtablo_Text::tablo_lines($message, $now, $max);
		$text       = Adtablo_Text::lines_text(
			$lines_data['top']['display'],
			$lines_data['bottom']['display']
		);

		$duration = (int) $task['DURATION'];

		if ($duration < 1)
		{
			$duration = (int) $runtime['Duration'];
		}

		$duration = max(5, $duration);

		$tablo_id  = $task['ID_TABLO'] ? (int) $task['ID_TABLO'] : (int) $runtime['DefaultTablo'];
		$tablo_row = Adtablo_Tablo::find($tablo_id);

		$sent  = FALSE;
		$note  = '';

		if ($tablo_row === NULL OR $tablo_row['IP'] === '')
		{
			$note = 'табло #'.$tablo_id.' не найдено в HL_PARAM';
		}
		elseif ($runtime['DryRun'])
		{
			$note = 'тестовый режим: команда не отправлена';
		}
		else
		{
			if ( ! class_exists('phpTablo'))
			{
				throw new Kohana_Exception('AdTablo: не найден класс phpTablo (модуль ver30 не подключён)');
			}

			$tablo = new Adtablo_Tablo($tablo_row['IP'], $tablo_row['PORT']);
			$tablo->setDisplayContext(
				$id_tablo,
				'adtablo',
				array(
					'task_id'    => (int) $task['ID'],
					'message_id' => (int) $task['ID_MESS'],
				),
				array('planned_ends_at' => $now + $duration)
			);
			$tablo->show_lines(array(
				'top'    => array('mode' => $lines_data['top']['mode'],    'text' => $lines_data['top']['text']),
				'bottom' => array('mode' => $lines_data['bottom']['mode'], 'text' => $lines_data['bottom']['text']),
			));

			$sent = $tablo->ok();
			$tablo->releaseWriter();

			if ( ! $sent)
			{
				if ($tablo->result === 'Deferred')
				{
					return array(
						'status'  => 'busy',
						'message' => $tablo->error_text(),
						'task_id' => $task['ID'],
					);
				}

				$note = 'табло '.$tablo_row['IP'].': '.$tablo->error_text();

				$state = $this->load_state($id_tablo);
				$state['status']     = 'error';
				$state['error']      = $note;
				$state['retry_at']   = $now + 10;
				$state['updated_at'] = $now;
				$this->save_state($id_tablo, $state);

				Adtablo_Dispatcher::log_error($note);

				return array(
					'status'  => 'error',
					'error'   => $note,
					'task_id' => $task['ID'],
				);
			}
		}

		if ($tablo_row === NULL OR $tablo_row['IP'] === '')
		{
			$state = $this->load_state($id_tablo);
			$state['status']     = 'error';
			$state['error']      = $note;
			$state['retry_at']   = $now + 30;
			$state['updated_at'] = $now;
			$this->save_state($id_tablo, $state);

			return array('status' => 'error', 'error' => $note, 'task_id' => $task['ID']);
		}

		$log_id = Adtablo_Log::start($task['ID'], $id_tablo, NULL, $now);

		$state = $this->default_state();
		$state['task_id']         = (int) $task['ID'];
		$state['message_id']      = (int) $task['ID_MESS'];
		$state['text']            = $text;
		$state['text_top']        = $lines_data['top']['display'];
		$state['text_bottom']     = $lines_data['bottom']['display'];
		$state['log_id']          = (int) $log_id;
		$state['started_at']      = $now;
		$state['ends_at']         = $now + $duration;
		$state['suspended']       = 0;
		$state['needs_redisplay'] = 0;
		$state['cleared']         = 0;
		$state['retry_at']        = 0;
		$state['error']           = '';
		$state['status']          = $resume ? 'resumed' : 'shown';
		$state['note']            = $note;
		$state['dry_run']         = $runtime['DryRun'];
		$state['updated_at']      = $now;
		$this->save_state($id_tablo, $state);

		return array(
			'status'   => $resume ? 'resumed' : 'shown',
			'task_id'  => $task['ID'],
			'text'     => $text,
			'duration' => $duration,
			'sent'     => $sent,
			'note'     => $note,
		);
	}

	/**
	 * Очистка табло.
	 *
	 * @param  integer $id_tablo
	 * @param  array   $runtime
	 * @return boolean
	 */
	protected function clear_screen($id_tablo, array $runtime)
	{
		$tablo_row = Adtablo_Tablo::find($id_tablo);

		if ($tablo_row === NULL OR $tablo_row['IP'] === '')
			return FALSE;

		if ($runtime['DryRun'])
			return TRUE;

		if ( ! class_exists('phpTablo'))
			return FALSE;

		$tablo = new Adtablo_Tablo($tablo_row['IP'], $tablo_row['PORT']);
		$tablo->setDisplayContext($id_tablo, 'adtablo');
		$tablo->clear_screen();
		$tablo->releaseWriter();

		if ($tablo->result === 'Deferred')
			return FALSE;

		if ( ! $tablo->ok())
		{
			$note = 'очистка табло '.$id_tablo.': '.$tablo->error_text();
			Adtablo_Dispatcher::log_error($note);

			$state = $this->load_state($id_tablo);
			$state['status']     = 'error';
			$state['error']      = $note;
			$state['retry_at']   = time() + 5;
			$state['updated_at'] = time();
			$this->save_state($id_tablo, $state);

			return FALSE;
		}

		return TRUE;
	}

	/**
	 * Следующая задача в циклическом переборе.
	 *
	 * @param  array        $active
	 * @param  integer|NULL $current_id
	 * @return array
	 */
	protected function pick_next(array $active, $current_id)
	{
		if (empty($active))
			return NULL;

		$current_id = (int) $current_id;

		if ( ! $current_id)
			return $active[0];

		foreach ($active as $index => $task)
		{
			if ($task['ID'] == $current_id)
			{
				$next = ($index + 1) % count($active);

				return $active[$next];
			}
		}

		return $active[0];
	}

	/**
	 * Список табло, которыми управляет диспетчер.
	 *
	 * @param  array $runtime
	 * @return array
	 */
	protected function tablo_ids(array $runtime)
	{
		if ($this->_tablo_id)
			return array($this->_tablo_id);

		$ids = array();

		$rows = Adtablo_Db::rows('SELECT DISTINCT ID_TABLO FROM AD_TASKLIST WHERE ID_TABLO IS NOT NULL AND ID_TABLO > 0 ORDER BY ID_TABLO');

		foreach ($rows as $row)
		{
			$ids[] = (int) $row['ID_TABLO'];
		}

		$default = (int) $runtime['DefaultTablo'];

		if ($default > 0)
			$ids[] = $default;

		$ids = array_values(array_unique($ids));
		sort($ids);

		return $ids ? $ids : array((int) $runtime['DefaultTablo']);
	}

	/**
	 * @param  array $task
	 * @return boolean
	 */
	public static function has_message(array $task)
	{
		return ( ! empty($task['ID_MESS']) AND $task['TEXT'] !== '');
	}

	/**
	 * Ключ состояния табло.
	 *
	 * @param  integer $id_tablo
	 * @return string
	 */
	protected function state_key($id_tablo)
	{
		return 'adtablo_state_'.(int) $id_tablo;
	}

	/**
	 * @return array
	 */
	protected function default_state()
	{
		return array(
			'task_id'         => NULL,
			'message_id'      => NULL,
			'text'            => '',
			'text_top'        => '',
			'text_bottom'     => '',
			'log_id'          => NULL,
			'started_at'      => 0,
			'ends_at'         => 0,
			'suspended'       => 0,
			'needs_redisplay' => 0,
			'cleared'         => 0,
			'retry_at'        => 0,
			'error'           => '',
			'note'            => '',
			'dry_run'         => 0,
			'status'          => 'idle',
			'updated_at'      => 0,
		);
	}

	/**
	 * @param  integer $id_tablo
	 * @return array
	 */
	public function load_state($id_tablo)
	{
		$state = Cache::instance()->get($this->state_key($id_tablo));

		if ( ! is_array($state))
			return $this->default_state();

		return array_merge($this->default_state(), $state);
	}

	/**
	 * @param  integer $id_tablo
	 * @param  array   $state
	 * @return void
	 */
	protected function save_state($id_tablo, array $state)
	{
		Cache::instance()->set($this->state_key($id_tablo), $state, 86400);
	}

	/**
	 * Записать признак работы диспетчера (для панели).
	 *
	 * @param  string $status
	 * @param  array  $details
	 * @return void
	 */
	protected function heartbeat($status, array $details = array())
	{
		Cache::instance()->set('adtablo_heartbeat', array(
			'time'    => date('Y-m-d H:i:s'),
			'ts'      => time(),
			'pid'     => function_exists('getmypid') ? getmypid() : 0,
			'status'  => $status,
			'details' => $details,
		), 3600);
	}

	/**
	 * Состояние диспетчера для панели (без выполнения тика).
	 *
	 * @return array|NULL
	 */
	public static function heartbeat_info()
	{
		$beat = Cache::instance()->get('adtablo_heartbeat');

		if ( ! is_array($beat))
			return NULL;

		$beat['age'] = time() - (int) Arr::get($beat, 'ts', 0);

		return $beat;
	}

	/**
	 * Состояния всех табло для панели.
	 *
	 * @return array
	 */
	public static function states()
	{
		$ids = array();

		// Все табло из HL_PARAM с заданным адресом: сюда попадает и табло,
		// на которое выводит только CVS (без рекламных задач).
		try
		{
			$rows = Adtablo_Db::rows(
				'SELECT ID FROM HL_PARAM'
				.' WHERE TABLO_IP IS NOT NULL AND TRIM(TABLO_IP) <> \'\''
				.' ORDER BY ID'
			);

			foreach ($rows as $row)
			{
				$ids[] = (int) $row['ID'];
			}
		}
		catch (Exception $e)
		{
			// Панель должна работать и при временной недоступности HL_PARAM.
		}

		// Табло, задействованные в расписании AdTablo.
		try
		{
			$rows = Adtablo_Db::rows(
				'SELECT DISTINCT ID_TABLO FROM AD_TASKLIST'
				.' WHERE ID_TABLO IS NOT NULL AND ID_TABLO > 0 ORDER BY ID_TABLO'
			);

			foreach ($rows as $row)
			{
				$ids[] = (int) $row['ID_TABLO'];
			}
		}
		catch (Exception $e)
		{
			// Расписание недоступно - показываем остальные табло.
		}

		try
		{
			$runtime = Adtablo_Settings::runtime();
			$ids[]   = (int) $runtime['DefaultTablo'];
		}
		catch (Exception $e)
		{
			// Настройки недоступны - показываем только табло из расписания.
		}

		// Табло, для которых есть подтверждённое состояние, даже если запись
		// о табло уже отсутствует в HL_PARAM и расписании.
		if (class_exists('Tablo_Display'))
		{
			try
			{
				$ids = array_merge($ids, Tablo_Display::ids());
			}
			catch (Exception $e)
			{
				Adtablo_Dispatcher::log_error('состояния табло: '.$e->getMessage());
			}
		}

		$ids = array_values(array_unique(array_filter($ids)));
		sort($ids);

		$dispatcher = new Adtablo_Dispatcher;
		$result     = array();

		foreach ($ids as $id)
		{
			$state   = $dispatcher->load_state($id);
			$display = Tablo_Display::get($id);

			$result[$id] = array(
				'id'      => $id,
				// Внутреннее состояние диспетчера нужно только для его алгоритма
				// и отдельной колонки панели. Содержимое табло берётся из display.
				'state'   => $state,
				'display' => $display,
				'mutex'   => Adtablo_Mutex::info($id),
				'tablo'   => Adtablo_Tablo::find($id),
			);
		}

		return $result;
	}

	/**
	 * Блокировка от второго экземпляра.
	 *
	 * @return boolean
	 */
	protected function lock()
	{
		$handle = @fopen($this->_lock_file, 'c+');

		if ( ! $handle)
			return FALSE;

		if ( ! flock($handle, LOCK_EX | LOCK_NB))
		{
			fclose($handle);
			return FALSE;
		}

		ftruncate($handle, 0);
		fwrite($handle, json_encode(array(
			'pid'   => function_exists('getmypid') ? getmypid() : 0,
			'start' => date('Y-m-d H:i:s'),
		)));
		fflush($handle);

		$this->_lock = $handle;

		return TRUE;
	}

	/**
	 * @return void
	 */
	protected function unlock()
	{
		if ($this->_lock)
		{
			flock($this->_lock, LOCK_UN);
			fclose($this->_lock);
			$this->_lock = NULL;
		}
	}

	/**
	 * @param  string $message
	 * @return void
	 */
	public static function log_error($message)
	{
		Kohana::$log->add(Log::ERROR, 'AdTablo: '.$message);
	}
}
