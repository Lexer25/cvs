<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Менеджер рекламы AdTablo: панель, тексты, расписание, настройки, журнал.
 *
 * URL:
 *   /adtablo                 - панель состояния
 *   /adtablo/messages        - рекламные тексты
 *   /adtablo/message[/<id>]  - форма текста
 *   /adtablo/tasks           - расписание
 *   /adtablo/task[/<id>]     - форма задачи
 *   /adtablo/settings        - параметры
 *   /adtablo/log             - журнал вывода
 *   /adtablo/test            - ручной вывод текста на табло
 *   /adtablo/install         - создание таблиц
 *   /adtablo/status          - состояние в JSON
 *   /adtablo/tick            - один тик диспетчера (localhost)
 *
 * @package    adtablo
 * @category   Controller
 */
class Controller_Adtablo extends Controller
{
	/** @var boolean */
	protected $_installed = FALSE;

	/** @var string|NULL */
	protected $_db_error = NULL;

	public function before()
	{
		parent::before();

		try
		{
			$this->_installed = Adtablo_Schema::installed();
		}
		catch (Exception $e)
		{
			$this->_installed = FALSE;
			$this->_db_error   = $e->getMessage();
		}
	}

	/**
	 * Панель состояния.
	 *
	 * @return void
	 */
	public function action_index()
	{
		if ( ! $this->ready())
			return;

		$runtime = Adtablo_Settings::runtime();
		$states  = Adtablo_Dispatcher::states();
		$tasks   = Adtablo_Tasks::all();
		$now     = time();

		$active = array();

		foreach ($tasks as $task)
		{
			if ($task['ISACTIVE'] AND $task['ID_MESS'] AND Adtablo_Tasks::is_due($task, $now))
			{
				$active[] = $task;
			}
		}

		$next_start = Adtablo_Tasks::next_start($tasks, $now);

		$this->_page('index', array(
			'runtime'    => $runtime,
			'states'     => $states,
			'tasks'      => $tasks,
			'active'     => $active,
			'next_start' => $next_start,
			'heartbeat'  => Adtablo_Dispatcher::heartbeat_info(),
			'messages'   => Adtablo_Messages::all(),
			'recent'     => Adtablo_Log::recent(10),
			'today_log'  => Adtablo_Log::today_count(),
			'server_now' => $now,
		), 'Менеджер рекламы', 'index');
	}

	/**
	 * Список рекламных текстов.
	 *
	 * @return void
	 */
	public function action_messages()
	{
		if ( ! $this->ready())
			return;

		$this->_page('messages', array(
			'messages' => Adtablo_Messages::all(),
		), 'Рекламные тексты', 'messages');
	}

	/**
	 * Форма текста.
	 *
	 * @return void
	 */
	public function action_message()
	{
		if ( ! $this->ready())
			return;

		$id     = (int) $this->request->param('id');
		$errors = array();
		$runtime = Adtablo_Settings::runtime();
		$modes   = Adtablo_Text::modes();

		if ($this->request->method() === Request::POST)
		{
			if ( ! $this->post_allowed())
				return;

			$values = array(
				'ID'          => $id,
				'TOP_TEXT'    => trim((string) $this->request->post('top_text')),
				'TOP_MODE'    => trim((string) $this->request->post('top_mode')),
				'TOP_FORMAT'  => trim((string) $this->request->post('top_format')),
				'BOTTOM_TEXT'   => trim((string) $this->request->post('bottom_text')),
				'BOTTOM_MODE'   => trim((string) $this->request->post('bottom_mode')),
				'BOTTOM_FORMAT' => trim((string) $this->request->post('bottom_format')),
			);

			$errors = $this->validate_message($values);

			if (empty($errors))
			{
				try
				{
					$saved = Adtablo_Messages::save($id, $values);
					$this->flash('success', 'Текст #'.$saved.' сохранён.');
					$this->redirect_to('adtablo/messages');
					return;
				}
				catch (Exception $e)
				{
					$errors[] = 'Не удалось сохранить текст: '.$e->getMessage();
				}
			}
		}
		elseif ($id)
		{
			$message = Adtablo_Messages::find($id);

			if ($message === NULL)
			{
				$this->flash('error', 'Текст #'.$id.' не найден.');
				$this->redirect_to('adtablo/messages');
				return;
			}

			$values = array(
				'ID'            => $id,
				'TOP_TEXT'      => $message['TOP_TEXT'],
				'TOP_MODE'      => $message['TOP_MODE'],
				'TOP_FORMAT'    => $message['TOP_FORMAT'],
				'BOTTOM_TEXT'   => $message['BOTTOM_TEXT'],
				'BOTTOM_MODE'   => $message['BOTTOM_MODE'],
				'BOTTOM_FORMAT' => $message['BOTTOM_FORMAT'],
			);
		}
		else
		{
			$values = array(
				'ID'            => 0,
				'TOP_TEXT'      => '',
				'TOP_MODE'      => $runtime['TopLineParams'],
				'TOP_FORMAT'    => '',
				'BOTTOM_TEXT'   => '',
				'BOTTOM_MODE'   => $runtime['BottomLineParams'],
				'BOTTOM_FORMAT' => '',
			);
		}

		$this->_page('message_form', array(
			'values' => $values,
			'errors' => $errors,
			'modes'  => $modes,
		), $id ? 'Текст #'.$id : 'Новый текст', 'messages');
	}

	/**
	 * Удаление текста.
	 *
	 * @return void
	 */
	public function action_message_delete()
	{
		if ( ! $this->ready())
			return;

		if ( ! $this->post_allowed())
			return;

		$id     = (int) $this->request->post('id');
		$errors = Adtablo_Messages::delete($id);

		if ($errors)
		{
			$this->flash('error', implode(' ', $errors));
		}
		else
		{
			$this->flash('success', 'Текст #'.$id.' удалён.');
		}

		$this->redirect_to('adtablo/messages');
	}

	/**
	 * Расписание.
	 *
	 * @return void
	 */
	public function action_tasks()
	{
		if ( ! $this->ready())
			return;

		$all_tasks = Adtablo_Tasks::all();
		$now       = time();

		foreach ($all_tasks as &$task)
		{
			$task['ACTIVE_NOW'] = ($task['ISACTIVE'] AND $task['ID_MESS'] AND Adtablo_Tasks::is_due($task, $now));
		}
		unset($task);

		$tablos  = Adtablo_Tablo::available();
		$filters = $this->task_filters();
		$tasks   = $this->filter_tasks($all_tasks, $filters, $tablos);

		$has_filters = (
			$filters['q'] !== ''
			OR $filters['tablo'] > 0
			OR $filters['status'] !== ''
			OR $filters['date'] !== ''
		);

		$this->_page('tasks', array(
			'tasks'       => $tasks,
			'total_tasks' => count($all_tasks),
			'tablos'      => $tablos,
			'filters'     => $filters,
			'has_filters' => $has_filters,
		), 'Расписание рекламы', 'tasks');
	}

	/**
	 * Форма задачи.
	 *
	 * @return void
	 */
	public function action_task()
	{
		if ( ! $this->ready())
			return;

		$id      = (int) $this->request->param('id');
		$errors  = array();
		$runtime = Adtablo_Settings::runtime();

		if ($this->request->method() === Request::POST)
		{
			if ( ! $this->post_allowed())
				return;

			$values = array(
				'ID'        => $id,
				'ID_MESS'   => (int) $this->request->post('id_mess'),
				'STARTDATE' => trim((string) $this->request->post('startdate')),
				'STOPDATE'  => trim((string) $this->request->post('stopdate')),
				'STARTTIME' => Adtablo_Tasks::time_value($this->request->post('starttime'), '00:00:00'),
				'STOPTIME'  => Adtablo_Tasks::time_value($this->request->post('stoptime'), '23:59:59'),
				'ISACTIVE'  => $this->request->post('isactive') ? 1 : 0,
				'DURATION'  => (int) $this->request->post('duration'),
				'ID_TABLO'  => (int) $this->request->post('id_tablo'),
			);

			$errors = $this->validate_task($values);

			if (empty($errors))
			{
				try
				{
					$saved = Adtablo_Tasks::save($values);
					$this->flash('success', 'Задача #'.$saved.' сохранена.');
					$this->redirect_to('adtablo/tasks');
					return;
				}
				catch (Exception $e)
				{
					$errors[] = 'Не удалось сохранить задачу: '.$e->getMessage();
				}
			}
		}
		elseif ($id)
		{
			$task = Adtablo_Tasks::find($id);

			if ($task === NULL)
			{
				$this->flash('error', 'Задача #'.$id.' не найдена.');
				$this->redirect_to('adtablo/tasks');
				return;
			}

			$values = $task;
		}
		else
		{
			$values = array(
				'ID'        => 0,
				'ID_MESS'   => 0,
				'STARTDATE' => date('Y-m-d'),
				'STOPDATE'  => date('Y-m-d', strtotime('+1 year')),
				'STARTTIME' => '00:00:00',
				'STOPTIME'  => '23:59:59',
				'ISACTIVE'  => 1,
				'DURATION'  => $runtime['Duration'],
				'ID_TABLO'  => $runtime['DefaultTablo'],
			);
		}

		$this->_page('task_form', array(
			'values'   => $values,
			'errors'   => $errors,
			'messages' => Adtablo_Messages::all(),
			'tablos'   => Adtablo_Tablo::available(),
		), $id ? 'Задача #'.$id : 'Новая задача', 'tasks');
	}

	/**
	 * Удаление задачи.
	 *
	 * @return void
	 */
	public function action_task_delete()
	{
		if ( ! $this->ready())
			return;

		if ( ! $this->post_allowed())
			return;

		$id = (int) $this->request->post('id');
		Adtablo_Tasks::delete($id);

		$this->flash('success', 'Задача #'.$id.' удалена.');
		$this->redirect_to('adtablo/tasks');
	}

	/**
	 * Включить/выключить задачу.
	 *
	 * @return void
	 */
	public function action_task_toggle()
	{
		if ( ! $this->ready())
			return;

		if ( ! $this->post_allowed())
			return;

		$id = (int) $this->request->post('id');
		Adtablo_Tasks::toggle($id);

		$this->flash('success', 'Задача #'.$id.': активность изменена.');
		$this->redirect_to('adtablo/tasks');
	}

	/**
	 * Настройки.
	 *
	 * @return void
	 */
	public function action_settings()
	{
		if ( ! $this->ready())
			return;

		$definitions = Adtablo_Settings::definitions();
		$errors      = array();

		if ($this->request->method() === Request::POST)
		{
			if ( ! $this->post_allowed())
				return;

			$values = array();

			foreach ($definitions as $name => $definition)
			{
				$values[$name] = (string) $this->request->post($name);
			}

			$other = $this->request->post('other');

			if (is_array($other))
			{
				foreach ($other as $name => $value)
				{
					$values[$name] = (string) $value;
				}
			}

			$new_name  = trim((string) $this->request->post('new_name'));
			$new_value = trim((string) $this->request->post('new_value'));

			if ($new_name !== '')
			{
				$values[$new_name] = $new_value;
			}

			$errors = Adtablo_Settings::save($values);

			if (empty($errors))
			{
				$this->flash('success', 'Настройки сохранены.');
				$this->redirect_to('adtablo/settings');
				return;
			}
		}

		$all = Adtablo_Settings::all();

		foreach ($definitions as $name => $definition)
		{
			if ( ! isset($all[$name]))
			{
				$definitions[$name]['value'] = (string) $definition['default'];
			}
			else
			{
				$definitions[$name]['value'] = $all[$name];
			}
		}

		$other = array();

		foreach ($all as $name => $value)
		{
			if ( ! isset($definitions[$name]))
			{
				$other[$name] = $value;
			}
		}

		$this->_page('settings', array(
			'definitions' => $definitions,
			'other'       => $other,
			'errors'      => $errors,
		), 'Настройки', 'settings');
	}

	/**
	 * Журнал вывода.
	 *
	 * @return void
	 */
	public function action_log()
	{
		if ( ! $this->ready())
			return;

		$filters = $this->log_filters();
		$result  = Adtablo_Log::search($filters, 50);

		$this->_page('log', array(
			'filters' => $filters,
			'result'  => $result,
			'tablos'  => Adtablo_Tablo::available(),
			'tasks'   => Adtablo_Tasks::all(),
			'query'   => $this->log_query_string($filters),
		), 'Журнал вывода', 'log');
	}

	/**
	 * Экспорт журнала в CSV.
	 *
	 * @return void
	 */
	public function action_log_csv()
	{
		if ( ! $this->ready())
			return;

		$filters = $this->log_filters();
		$filters['page'] = 1;
		$result = Adtablo_Log::search($filters, 5000);

		$lines = array();
		$lines[] = implode(';', array('ID', 'Начало', 'Задача', 'Табло', 'Текст', 'Прервано', 'Длительность, с', 'Внешнее'));

		foreach ($result['rows'] as $row)
		{
			$lines[] = implode(';', array(
				$row['ID'],
				$row['START'],
				$row['ID_TASK'] ? $row['ID_TASK'] : '',
				$row['ID_TABLO'],
				'"'.str_replace('"', '""', $row['TEXT']).'"',
				$row['INTERRUPT'],
				$row['DURATION'],
				$row['EXTERNAL'] ? 'да' : '',
			));
		}

		$this->response
			->headers('Content-Type', 'text/csv; charset=utf-8')
			->headers('Content-Disposition', 'attachment; filename="adtablo-log-'.date('Ymd-His').'.csv"')
			->body("\xEF\xBB\xBF".implode("\r\n", $lines));
	}

	/**
	 * Ручной вывод текста на табло.
	 *
	 * @return void
	 */
	public function action_test()
	{
		if ( ! $this->ready())
			return;

		$runtime = Adtablo_Settings::runtime();
		$errors  = array();
		$sent    = NULL;

		if ($this->request->method() === Request::POST)
		{
			if ( ! $this->post_allowed())
				return;

			$id_message = (int) $this->request->post('id_message');
			$custom     = trim((string) $this->request->post('text'));
			$id_tablo   = (int) $this->request->post('id_tablo');

			$message = NULL;
			$text    = $custom;

			if ($text === '' AND $id_message)
			{
				$message = Adtablo_Messages::find($id_message);

				if ($message)
				{
					$text = $message['TEXT'];
				}
			}
			elseif ($text !== '')
			{
				// Свой текст выводится бегущей строкой в нижнюю строку.
				$message = array(
					'TOP_TEXT'      => '',
					'TOP_PARAMS'    => 'fixed',
					'TOP_MODE'      => 'fixed',
					'BOTTOM_TEXT'   => $text,
					'BOTTOM_PARAMS' => 'scroll',
					'BOTTOM_MODE'   => 'scroll',
				);
			}

			if ($text === '')
			{
				$errors[] = 'Укажите текст или выберите рекламный текст.';
			}

			if ($id_tablo < 1)
			{
				$errors[] = 'Выберите табло.';
			}

			if (empty($errors))
			{
				$tablo_row = Adtablo_Tablo::find($id_tablo);

				if ($tablo_row === NULL OR $tablo_row['IP'] === '')
				{
					$errors[] = 'Табло #'.$id_tablo.' не найдено в HL_PARAM.';
				}
				elseif (Adtablo_Mutex::busy($id_tablo))
				{
					$errors[] = 'Табло занято сообщением CVS (мьютекс '.Adtablo_Mutex::name($id_tablo).').';
				}
				else
				{
					$max        = (int) Kohana::$config->load('adtablo')->get('max_text_length', 240);
					$lines_data = Adtablo_Text::tablo_lines($message, NULL, $max);
					$rendered   = Adtablo_Text::lines_text(
						$lines_data['top']['display'],
						$lines_data['bottom']['display']
					);

					if ($runtime['DryRun'])
					{
						$sent = array('ok' => TRUE, 'text' => 'Тестовый режим: команда не отправлена.');
					}
					else
					{
						$tablo = new Adtablo_Tablo($tablo_row['IP'], $tablo_row['PORT']);
						$tablo->setDisplayContext($id_tablo, 'manual', array(
							'message_id' => $custom !== '' ? 0 : $id_message,
							'custom'     => $custom !== '',
						));
						$tablo->show_lines(array(
							'top'    => array('mode' => $lines_data['top']['mode'],    'text' => $lines_data['top']['text']),
							'bottom' => array('mode' => $lines_data['bottom']['mode'], 'text' => $lines_data['bottom']['text']),
						));
						$tablo->releaseWriter();

						$sent = array(
							'ok'    => $tablo->ok(),
							'text'  => $tablo->ok() ? 'Команда отправлена.' : $tablo->error_text(),
							'tablo' => $tablo_row,
							'raw'   => $rendered,
						);
					}

					if ($sent['ok'])
					{
						Adtablo_Log::external($rendered, $id_tablo);
					}
				}
			}
		}

		$this->_page('test', array(
			'messages' => Adtablo_Messages::all(),
			'tablos'   => Adtablo_Tablo::available(),
			'errors'   => $errors,
			'sent'     => $sent,
			'runtime'  => $runtime,
			'selected' => (int) $this->request->post('id_tablo'),
		), 'Проверка вывода', 'test');
	}

	/**
	 * Снять мьютекс табло (аварийно).
	 *
	 * @return void
	 */
	public function action_mutex_clear()
	{
		if ( ! $this->ready())
			return;

		if ( ! $this->post_allowed())
			return;

		$id_tablo = (int) $this->request->post('id_tablo');
		Adtablo_Mutex::clear($id_tablo);

		$this->flash('success', 'Мьютекс табло #'.$id_tablo.' снят.');
		$this->redirect_to('adtablo');
	}

	/**
	 * Включить/выключить рекламу.
	 *
	 * @return void
	 */
	public function action_toggle_enabled()
	{
		if ( ! $this->ready())
			return;

		if ( ! $this->post_allowed())
			return;

		$enabled = Adtablo_Settings::get_bool('Enabled', TRUE);
		Adtablo_Settings::save(array('Enabled' => $enabled ? '0' : '1'));

		$this->flash('success', $enabled ? 'Реклама выключена.' : 'Реклама включена.');
		$this->redirect_to('adtablo');
	}

	/**
	 * Состояние в JSON (для автообновления панели).
	 *
	 * @return void
	 */
	public function action_status()
	{
		$out = array('time' => date('Y-m-d H:i:s'), 'heartbeat' => NULL, 'tablos' => array());

		if ($this->_db_error)
		{
			$out['error'] = $this->_db_error;
		}
		elseif ($this->_installed)
		{
			try
			{
				$beat = Adtablo_Dispatcher::heartbeat_info();

				if ($beat)
				{
					$out['heartbeat'] = array(
						'time'   => $beat['time'],
						'age'    => $beat['age'],
						'pid'    => $beat['pid'],
						'status' => $beat['status'],
					);
				}

				$now = time();

				foreach (Adtablo_Dispatcher::states() as $id => $row)
				{
					$state   = $row['state'];
					$display = $row['display'];
					$lines   = array();

					foreach ($display['lines'] as $line)
					{
						$line['confirmed_at_text'] = $line['confirmed_at']
							? date('Y-m-d H:i:s', $line['confirmed_at'])
							: '';
						$lines[] = $line;
					}

					$ends_in = Tablo_Display::ends_in($display, $now);

					$out['tablos'][] = array(
						'id'           => $id,
						'name'         => $row['tablo'] ? $row['tablo']['NAME'] : 'табло #'.$id,
						'ip'           => $row['tablo'] ? $row['tablo']['IP'] : '',
						'port'         => $row['tablo'] ? $row['tablo']['PORT'] : 0,
						// Содержимое - из общего сервиса подтверждённых команд.
						'known'        => (bool) $display['known'],
						'has_state'    => (bool) $display['known'],
						'source'       => $display['source'],
						'source_label' => Tablo_Display::source_label($display['source'], $display['source_ref']),
						'source_ref'   => $display['source_ref'],
						'content_source_label' => Tablo_Display::content_source_label($display),
						'updated_at'   => (int) $display['updated_at'],
						'updated'      => $display['updated_at'] ? date('H:i:s', $display['updated_at']) : '',
						'lines'        => $lines,
						'text'         => Tablo_Display::lines_text($display),
						'text_top'     => Tablo_Display::position_text($display, 'top'),
						'text_bottom'  => Tablo_Display::position_text($display, 'bottom'),
						'ends_in'      => $ends_in,
						'planned_ends_at' => (int) $display['planned_ends_at'],
						// Мьютекс и диспетчер - отдельно от содержимого табло.
						'busy'         => $row['mutex']['busy'],
						'mutex'        => array(
							'name' => $row['mutex']['name'],
							'busy' => $row['mutex']['busy'],
						),
						'status'       => $state['status'],
						'dispatcher'   => array(
							'status'     => $state['status'],
							'task_id'    => $state['task_id'],
							'message_id' => $state['message_id'],
							'error'      => $state['error'],
							'note'       => $state['note'],
							'updated_at' => (int) $state['updated_at'],
						),
						'error'        => $state['error'],
					);
				}
			}
			catch (Exception $e)
			{
				$out['error'] = $e->getMessage();
			}
		}

		$this->response
			->headers('Content-Type', 'application/json; charset=utf-8')
			->body(json_encode($out, JSON_UNESCAPED_UNICODE));
	}

	/**
	 * Один тик диспетчера по HTTP (localhost).
	 *
	 * @return void
	 */
	public function action_tick()
	{
		$allow = (bool) Kohana::$config->load('adtablo')->get('allow_web_tick', TRUE);
		$ip    = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';

		if ( ! $allow OR ! in_array($ip, array('127.0.0.1', '::1'), TRUE))
		{
			$this->response->status(403)->body('Запрещено');
			return;
		}

		if ( ! $this->_installed)
		{
			$this->response->status(503)->body('Таблицы AdTablo не созданы');
			return;
		}

		try
		{
			$dispatcher = new Adtablo_Dispatcher;
			$result = $dispatcher->tick();

			$this->response
				->headers('Content-Type', 'application/json; charset=utf-8')
				->body(json_encode($result, JSON_UNESCAPED_UNICODE));
		}
		catch (Exception $e)
		{
			$this->response->status(500)->body($e->getMessage());
		}
	}

	/**
	 * Установка таблиц.
	 *
	 * @return void
	 */
	public function action_install()
	{
		$results = array();
		$errors  = array();

		if ($this->request->method() === Request::POST)
		{
			if ( ! $this->post_allowed())
				return;

			if ($this->_db_error)
			{
				$errors[] = $this->_db_error;
			}
			else
			{
				try
				{
					$results = Adtablo_Schema::install();
					$this->_installed = Adtablo_Schema::installed();

					$failed = 0;

					foreach ($results as $row)
					{
						if ($row['status'] === 'error')
						{
							$failed++;
						}
					}

					if ($failed)
					{
						$this->flash('error', 'Установка завершена с ошибками: '.$failed.'.');
					}
					else
					{
						$this->flash('success', 'Таблицы AdTablo готовы.');
					}
				}
				catch (Exception $e)
				{
					$errors[] = $e->getMessage();
				}
			}
		}

		$this->_page('install', array(
			'results'    => $results,
			'errors'     => $errors,
			'installed'  => $this->_installed,
			'status'     => $this->schema_status(),
			'sql_path'   => Adtablo_Schema::sql_path(),
			'sql_text'   => is_file(Adtablo_Schema::sql_path()) ? file_get_contents(Adtablo_Schema::sql_path()) : '',
			'db_error'   => $this->_db_error,
		), 'Установка модуля', 'install');
	}

	/**
	 * Проверка готовности БД: таблицы, подключение.
	 *
	 * @return boolean
	 */
	protected function ready()
	{
		if ($this->_db_error)
		{
			$this->render_error('Нет подключения к базе данных: '.$this->_db_error);
			return FALSE;
		}

		if ( ! $this->_installed)
		{
			$this->flash('error', 'Таблицы модуля не созданы. Выполните установку.');
			$this->redirect_to('adtablo/install');
			return FALSE;
		}

		return TRUE;
	}

	/**
	 * HTML страницы с ошибкой.
	 *
	 * @param  string $message
	 * @return void
	 */
	protected function render_error($message)
	{
		$this->response
			->status(500)
			->headers('Content-Type', 'text/html; charset=utf-8')
			->body($this->page_html('error', array('message' => $message), 'Ошибка', 'install'));
	}

	/**
	 * Отрисовка страницы.
	 *
	 * @param string $view
	 * @param array  $data
	 * @param string $title
	 * @param string $active
	 * @return void
	 */
	protected function _page($view, array $data = array(), $title = '', $active = '')
	{
		$this->response
			->headers('Content-Type', 'text/html; charset=utf-8')
			->body($this->page_html($view, $data, $title, $active));
	}

	/**
	 * Собрать HTML.
	 *
	 * @param  string $view
	 * @param  array  $data
	 * @param  string $title
	 * @param  string $active
	 * @return string
	 */
	protected function page_html($view, array $data, $title, $active)
	{
		$flash  = $this->flash_get();
		$header = $this->header_status();

		$data['flash']  = $flash;
		$data['header'] = $header;

		$content = View::factory('adtablo/'.$view, $data)->render();

		return View::factory('adtablo/template', array(
			'title'   => $title,
			'active'  => $active,
			'content' => $content,
			'flash'   => $flash,
			'header'  => $header,
			'version' => Kohana::$config->load('adtablo')->get('version', '1.0'),
		))->render();
	}

	/**
	 * Статус в шапке.
	 *
	 * @return array
	 */
	protected function header_status()
	{
		$status = array(
			'installed' => $this->_installed,
			'enabled'   => FALSE,
			'dry_run'   => FALSE,
			'heartbeat' => NULL,
		);

		if ($this->_installed)
		{
			try
			{
				$runtime = Adtablo_Settings::runtime();

				$status['enabled'] = $runtime['Enabled'];
				$status['dry_run'] = $runtime['DryRun'];
				$status['heartbeat'] = Adtablo_Dispatcher::heartbeat_info();
			}
			catch (Exception $e)
			{
				$status['error'] = $e->getMessage();
			}
		}

		return $status;
	}

	/**
	 * Состояние объектов схемы для страницы установки.
	 *
	 * @return array
	 */
	protected function schema_status()
	{
		$result = array(
			'tables'     => array(),
			'columns'    => array(),
			'generators' => array(),
			'triggers'   => array(),
		);

		if ($this->_db_error)
			return $result;

		foreach (Adtablo_Schema::$tables as $table)
		{
			try
			{
				$result['tables'][$table] = Adtablo_Schema::exists_table($table);
			}
			catch (Exception $e)
			{
				$result['tables'][$table] = FALSE;
			}
		}

		foreach (Adtablo_Schema::$columns as $table => $columns)
		{
			foreach ($columns as $column)
			{
				try
				{
					$result['columns'][$table.'.'.$column] = Adtablo_Schema::exists_column($table, $column);
				}
				catch (Exception $e)
				{
					$result['columns'][$table.'.'.$column] = FALSE;
				}
			}
		}

		foreach (array('GEN_AD_MESSAGES_ID', 'GEN_AD_TASKLIST_ID', 'GEN_AD_LOG_ID') as $generator)
		{
			try
			{
				$result['generators'][$generator] = Adtablo_Schema::exists_generator($generator);
			}
			catch (Exception $e)
			{
				$result['generators'][$generator] = FALSE;
			}
		}

		foreach (array('AD_MESSAGES_BI', 'AD_TASKLIST_BI', 'AD_LOG_BI') as $trigger)
		{
			try
			{
				$result['triggers'][$trigger] = Adtablo_Schema::exists_trigger($trigger);
			}
			catch (Exception $e)
			{
				$result['triggers'][$trigger] = FALSE;
			}
		}

		return $result;
	}

	/**
	 * Фильтры списка задач из GET.
	 *
	 * @return array
	 */
	protected function task_filters()
	{
		$query  = $this->request->query();
		$q      = array_key_exists('q', $query) ? trim((string) $query['q']) : '';
		$tablo  = max(0, (int) Arr::get($query, 'tablo', 0));
		$status = trim((string) Arr::get($query, 'status', ''));
		$date   = trim((string) Arr::get($query, 'date', ''));

		if ( ! in_array($status, array('', 'active_now', 'enabled', 'disabled'), TRUE))
		{
			$status = '';
		}

		if ($date !== '' AND ( ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) OR ! $this->valid_date($date)))
		{
			$date = '';
		}

		if (function_exists('mb_substr'))
		{
			$q = mb_substr($q, 0, 200, 'UTF-8');
		}

		return array(
			'q'      => $q,
			'tablo'  => $tablo,
			'status' => $status,
			'date'   => $date,
		);
	}

	/**
	 * Применить фильтры к списку задач.
	 *
	 * @param  array $tasks
	 * @param  array $filters
	 * @param  array $tablos
	 * @return array
	 */
	protected function filter_tasks(array $tasks, array $filters, array $tablos)
	{
		$names = array();

		foreach ($tablos as $tablo)
		{
			$names[(int) $tablo['ID']] = $tablo['NAME'];
		}

		$needle = ($filters['q'] !== '') ? mb_strtolower($filters['q'], 'UTF-8') : '';
		$result = array();

		foreach ($tasks as $task)
		{
			if ($filters['tablo'] > 0 AND (int) $task['ID_TABLO'] !== $filters['tablo'])
				continue;

			if ($filters['status'] === 'active_now' AND empty($task['ACTIVE_NOW']))
				continue;

			if ($filters['status'] === 'enabled' AND empty($task['ISACTIVE']))
				continue;

			if ($filters['status'] === 'disabled' AND ! empty($task['ISACTIVE']))
				continue;

			if ($filters['date'] !== '')
			{
				$start = Adtablo_Tasks::date_value($task['STARTDATE']);
				$stop  = Adtablo_Tasks::date_value($task['STOPDATE']);

				if ($start !== '' AND $filters['date'] < $start)
					continue;

				if ($stop !== '' AND $filters['date'] > $stop)
					continue;
			}

			if ($needle !== '')
			{
				$tablo_id   = (int) $task['ID_TABLO'];
				$tablo_name = isset($names[$tablo_id]) ? $names[$tablo_id] : '';
				$haystack   = '#'.$task['ID'].' '.$task['ID'].' #'.$task['ID_MESS'].' '.$task['ID_MESS']
					.' '.$task['TOP_TEXT'].' '.$task['BOTTOM_TEXT'].' '.$task['TEXT']
					.' #'.$tablo_id.' '.$tablo_name;

				if (mb_strpos(mb_strtolower($haystack, 'UTF-8'), $needle, 0, 'UTF-8') === FALSE)
					continue;
			}

			$result[] = $task;
		}

		return $result;
	}

	/**
	 * Фильтры журнала из GET.
	 *
	 * @return array
	 */
	protected function log_filters()
	{
		$query = $this->request->query();

		$from = array_key_exists('from', $query) ? trim((string) $query['from']) : date('Y-m-d');
		$to   = array_key_exists('to', $query) ? trim((string) $query['to']) : date('Y-m-d');

		$filters = array(
			'from'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : '',
			'to'       => preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : '',
			'tablo'    => (int) Arr::get($query, 'tablo', 0),
			'task'     => (int) Arr::get($query, 'task', 0),
			'external' => (int) Arr::get($query, 'external', 0),
			'page'     => max(1, (int) Arr::get($query, 'page', 1)),
		);

		return $filters;
	}

	/**
	 * Строка GET-параметров журнала для ссылок.
	 *
	 * @param  array $filters
	 * @return string
	 */
	protected function log_query_string(array $filters)
	{
		$params = array();

		foreach (array('from', 'to', 'tablo', 'task', 'external') as $key)
		{
			if ( ! empty($filters[$key]))
			{
				$params[$key] = $filters[$key];
			}
		}

		return http_build_query($params);
	}

	/**
	 * Проверка POST и CSRF-токена.
	 *
	 * @return boolean
	 */
	protected function post_allowed()
	{
		if ($this->request->method() !== Request::POST)
		{
			$this->response->status(405)->body('Только POST');
			return FALSE;
		}

		if ( ! Security::check($this->request->post('token')))
		{
			$this->response->status(400)->body('Устарел CSRF-токен. Обновите страницу и повторите действие.');
			return FALSE;
		}

		return TRUE;
	}

	/**
	 * Валидация текста.
	 *
	 * @param  array $values
	 * @return array ошибки
	 */
	protected function validate_message(array $values)
	{
		$errors = array();

		if ($values['TOP_TEXT'] === '' AND $values['BOTTOM_TEXT'] === '')
		{
			$errors[] = 'Укажите текст хотя бы одной строки объявления.';
		}

		$max = (int) Kohana::$config->load('adtablo')->get('max_text_length', 240);

		foreach (array('TOP' => 'верхней', 'BOTTOM' => 'нижней') as $prefix => $line_name)
		{
			$mode = Arr::get($values, $prefix.'_MODE', '');

			if ( ! Adtablo_Text::is_mode($mode))
			{
				$errors[] = 'Параметры '.$line_name.' строки указаны неверно (доступны fixed / scroll).';
			}

			$params = Adtablo_Text::build_params($mode, Arr::get($values, $prefix.'_FORMAT', ''));

			if (Adtablo_Text::length($params) > 255)
			{
				$errors[] = 'Параметры '.$line_name.' строки длиннее 255 байт.';
			}

			$rendered = Adtablo_Text::render(Arr::get($values, $prefix.'_TEXT', ''), $params);

			if (Adtablo_Text::length($rendered) > $max)
			{
				$errors[] = 'Текст '.$line_name.' строки длиннее '.$max.' байт в кодировке табло.';
			}
		}

		return $errors;
	}

	/**
	 * Валидация задачи.
	 *
	 * @param  array $values
	 * @return array ошибки
	 */
	protected function validate_task(array $values)
	{
		$errors = array();

		if ($values['ID_MESS'] < 1 OR Adtablo_Messages::find($values['ID_MESS']) === NULL)
		{
			$errors[] = 'Выберите рекламный текст.';
		}

		if ($values['STARTDATE'] !== '' AND ! $this->valid_date($values['STARTDATE']))
		{
			$errors[] = 'Дата начала указана неверно.';
		}

		if ($values['STOPDATE'] !== '' AND ! $this->valid_date($values['STOPDATE']))
		{
			$errors[] = 'Дата окончания указана неверно.';
		}

		if ($values['STARTDATE'] !== '' AND $values['STOPDATE'] !== ''
			AND $values['STARTDATE'] > $values['STOPDATE'])
		{
			$errors[] = 'Дата окончания раньше даты начала.';
		}

		if ($values['DURATION'] < 5 OR $values['DURATION'] > 3600)
		{
			$errors[] = 'Длительность показа: от 5 до 3600 секунд.';
		}

		if ($values['ID_TABLO'] < 1 OR Adtablo_Tablo::find($values['ID_TABLO']) === NULL)
		{
			$errors[] = 'Выберите табло из HL_PARAM.';
		}

		return $errors;
	}

	/**
	 * @param  string $value
	 * @return boolean
	 */
	protected function valid_date($value)
	{
		$date = DateTime::createFromFormat('Y-m-d', $value);

		return ($date AND $date->format('Y-m-d') === $value);
	}

	/**
	 * @param  string $type
	 * @param  string $text
	 * @return void
	 */
	protected function flash($type, $text)
	{
		Session::instance()->set('adtablo_flash', array('type' => $type, 'text' => $text));
	}

	/**
	 * @return array|NULL
	 */
	protected function flash_get()
	{
		$flash = Session::instance()->get_once('adtablo_flash');

		return is_array($flash) ? $flash : NULL;
	}

	/**
	 * @param  string $path
	 * @return void
	 */
	protected function redirect_to($path)
	{
		$this->response
			->status(303)
			->headers('Location', URL::site($path));
	}
}
