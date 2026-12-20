<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Текущее (подтверждённое) содержимое табло.
 *
 * Сервис общий для CVS, менеджера рекламы и ручного вывода. Состояние
 * сохраняется в общем кэше Kohana (не в памяти PHP-процесса) и меняется
 * только после ответа устройства "OK". Запись выполняется под файловой
 * блокировкой, чтобы более старое подтверждение не перезаписало более новое.
 *
 * Сервис не зависит от таблиц модуля AdTablo: его можно использовать и при
 * выключенном менеджере рекламы.
 *
 * @package    ver30
 * @category   Tablo
 */
class Tablo_Display
{
	const STATE_PREFIX = 'tablo_display_state_';
	const INDEX_KEY    = 'tablo_display_ids';
	const LOCK_FILE    = 'tablo_display.lock';

	/**
	 * Пустая (неизвестная) запись табло.
	 *
	 * @param  integer $id_tablo
	 * @return array
	 */
	public static function default_state($id_tablo = 0)
	{
		return array(
			'id_tablo'        => (int) $id_tablo,
			'known'           => FALSE,
			'source'          => '',
			'source_ref'      => array(),
			'updated_at'      => 0,
			'updated_micro'   => 0,
			'lines'           => array(),
			'last_clear'      => NULL,
			'planned_ends_at' => 0,
		);
	}

	/**
	 * Прочитать состояние табло.
	 *
	 * Потеря хранилища или повреждённая запись означают "состояние неизвестно".
	 *
	 * @param  integer $id_tablo
	 * @return array
	 */
	public static function get($id_tablo)
	{
		$id_tablo = (int) $id_tablo;

		if ($id_tablo < 1)
			return self::default_state(0);

		try
		{
			$state = Cache::instance()->get(self::state_key($id_tablo));
		}
		catch (Exception $e)
		{
			self::log_error('чтение табло #'.$id_tablo.': '.$e->getMessage());
			return self::default_state($id_tablo);
		}

		if ( ! is_array($state))
			return self::default_state($id_tablo);

		return self::normalize_state($state, $id_tablo);
	}

	/**
	 * Записать подтверждённую команду вывода.
	 *
	 * @param  integer $id_tablo   идентификатор табло (HL_PARAM.ID / id_gate)
	 * @param  string  $command    clearTablo | text | scrolText
	 * @param  string  $coordinate координата в байтах протокола
	 * @param  string  $text       фактически переданный текст (WIN1251)
	 * @param  string  $result     ответ устройства; пишем только для "OK"
	 * @param  array   $context    id_tablo, source, source_ref, planned_ends_at
	 * @param  integer $confirmed_at необязательное время подтверждения
	 * @return boolean
	 */
	public static function confirm($id_tablo, $command, $coordinate, $text, $result, array $context = array(), $confirmed_at = NULL)
	{
		$id_tablo = (int) $id_tablo;

		if ($id_tablo < 1 OR $result !== 'OK')
			return FALSE;

		$command = (string) $command;

		if ( ! in_array($command, array('clearTablo', 'text', 'scrolText'), TRUE))
			return FALSE;

		$source = isset($context['source']) ? trim((string) $context['source']) : '';

		// Без явного контекста нельзя угадывать табло по IP.
		if ($source === '')
			return FALSE;

		$lock = self::lock();

		try
		{
			$state = self::load_locked($id_tablo);
			$stamp = ($confirmed_at !== NULL) ? (float) $confirmed_at : microtime(TRUE);
			$now   = (int) $stamp;

			$previous = (float) $state['updated_micro'];

			if ($previous <= 0)
				$previous = (float) $state['updated_at'];

			// Не перезаписываем более свежее состояние более старым.
			if ( ! empty($state['known']) AND $previous > $stamp)
			{
				self::unlock($lock);
				return FALSE;
			}

			$ref = self::normalize_ref(isset($context['source_ref']) ? $context['source_ref'] : array());

			if ($command === 'clearTablo')
			{
				$state['lines']           = array();
				$state['source']          = 'clear';
				$state['source_ref']      = array(
					'by_source' => $source,
					'by_ref'    => $ref,
				);
				$state['last_clear']      = array(
					'command'      => 'clearTablo',
					'source'       => $source,
					'source_ref'   => $ref,
					'confirmed_at' => $now,
				);
				$state['planned_ends_at'] = 0;
			}
			else
			{
				$parsed   = self::parse_coordinate($coordinate);
				$screen   = $parsed['screen'];
				$position = $parsed['position'];
				$utf8     = self::decode_text($text);

				// Строка на этом экране и в этом положении заменяется последней
				// фактически выведенной строкой. Пустой текст удаляет строку.
				$lines = array();

				foreach ($state['lines'] as $line)
				{
					if ((int) $line['screen'] === $screen AND $line['position'] === $position)
						continue;

					$lines[] = $line;
				}

				if ($utf8 !== '')
				{
					$lines[] = array(
						'id_tablo'       => $id_tablo,
						'screen'         => $screen,
						'position'       => $position,
						'command'        => $command,
						'mode'           => ($command === 'scrolText') ? 'scroll' : 'fixed',
						'coordinate_hex' => strtoupper(bin2hex((string) $coordinate)),
						'text'           => $utf8,
						'source'         => $source,
						'source_ref'     => $ref,
						'confirmed_at'   => $now,
					);
				}

				usort($lines, array('Tablo_Display', 'compare_lines'));

				$state['lines']      = $lines;
				$state['source']     = $source;
				$state['source_ref'] = $ref;
				$state['planned_ends_at'] = ($source === 'adtablo' AND ! empty($context['planned_ends_at']))
					? (int) $context['planned_ends_at']
					: 0;
			}

			$state['known']         = TRUE;
			$state['updated_at']    = $now;
			$state['updated_micro'] = $stamp;

			if ( ! self::save_locked($id_tablo, $state))
			{
				self::unlock($lock);
				return FALSE;
			}

			try
			{
				self::index_add($id_tablo);
			}
			catch (Exception $e)
			{
				// Состояние уже сохранено; ошибка индекса не должна ломать вывод.
				self::log_error('индекс табло #'.$id_tablo.': '.$e->getMessage());
			}

			self::unlock($lock);

			return TRUE;
		}
		catch (Exception $e)
		{
			self::unlock($lock);
			self::log_error('запись табло #'.$id_tablo.': '.$e->getMessage());
			return FALSE;
		}
	}

	/**
	 * Идентификаторы табло, для которых есть подтверждённое состояние.
	 *
	 * @return array
	 */
	public static function ids()
	{
		try
		{
			$ids = Cache::instance()->get(self::INDEX_KEY);
		}
		catch (Exception $e)
		{
			self::log_error('чтение индекса табло: '.$e->getMessage());
			return array();
		}

		if ( ! is_array($ids))
			return array();

		$result = array();

		foreach (array_unique(array_map('intval', $ids)) as $id)
		{
			if ($id < 1)
				continue;

			$state = self::get($id);

			if ( ! empty($state['known']))
				$result[] = $id;
		}

		sort($result);

		return $result;
	}

	/**
	 * Состояния всех табло с подтверждёнными данными.
	 *
	 * @return array id_tablo => state
	 */
	public static function all()
	{
		$result = array();

		foreach (self::ids() as $id)
		{
			$result[$id] = self::get($id);
		}

		return $result;
	}

	/**
	 * Признак наличия подтверждённого состояния.
	 *
	 * @param  array $state
	 * @return boolean
	 */
	public static function is_known(array $state)
	{
		return ! empty($state['known']);
	}

	/**
	 * Источник последней операции (краткая подпись для интерфейса/JSON).
	 *
	 * @param  string $source
	 * @param  mixed  $ref
	 * @return string
	 */
	public static function source_label($source, $ref = array())
	{
		$source = (string) $source;
		$ref    = is_array($ref) ? $ref : array();
		$parts  = array();

		switch ($source)
		{
			case 'adtablo':
				$label = 'реклама';

				if ( ! empty($ref['task_id']))
					$parts[] = 'задача #'.(int) $ref['task_id'];

				if ( ! empty($ref['message_id']))
					$parts[] = 'текст #'.(int) $ref['message_id'];
			break;

			case 'cvs':
				$label = 'CVS';

				if ( ! empty($ref['id_gate']))
					$parts[] = 'ворота #'.(int) $ref['id_gate'];
			break;

			case 'manual':
				$label = 'ручной вывод';

				if ( ! empty($ref['message_id']))
					$parts[] = 'текст #'.(int) $ref['message_id'];
				elseif ( ! empty($ref['custom']))
					$parts[] = 'свой текст';
			break;

			case 'clear':
				if ( ! empty($ref['by_source']))
				{
					$inner = self::source_label(
						$ref['by_source'],
						isset($ref['by_ref']) ? $ref['by_ref'] : array()
					);

					return 'очистка ('.$inner.')';
				}

				return 'очистка';

			case 'mixed':
				return 'смешанный';

			default:
				$label = ($source !== '') ? $source : 'неизвестно';
		}

		return empty($parts) ? $label : $label.', '.implode(', ', $parts);
	}

	/**
	 * Источник содержимого для панели: общий или "смешанный".
	 *
	 * @param  array $state
	 * @return string
	 */
	public static function content_source_label(array $state)
	{
		if (empty($state['lines']))
			return self::source_label(
				isset($state['source']) ? $state['source'] : '',
				isset($state['source_ref']) ? $state['source_ref'] : array()
			);

		$labels = array();

		foreach ($state['lines'] as $line)
		{
			$label = self::source_label(
				isset($line['source']) ? $line['source'] : '',
				isset($line['source_ref']) ? $line['source_ref'] : array()
			);
			$labels[$label] = TRUE;
		}

		if (count($labels) > 1)
			return 'смешанный';

		$keys = array_keys($labels);

		return $keys ? $keys[0] : self::source_label(
			isset($state['source']) ? $state['source'] : '',
			isset($state['source_ref']) ? $state['source_ref'] : array()
		);
	}

	/**
	 * Подпись режима строки.
	 *
	 * @param  string $mode
	 * @return string
	 */
	public static function mode_label($mode)
	{
		return ($mode === 'scroll') ? 'бегущая' : 'фиксированная';
	}

	/**
	 * Весь подтверждённый текст табло (для совместимого поля JSON).
	 *
	 * @param  array $state
	 * @return string
	 */
	public static function lines_text(array $state)
	{
		$parts = array();

		foreach ((isset($state['lines']) AND is_array($state['lines'])) ? $state['lines'] : array() as $line)
		{
			if (isset($line['text']) AND (string) $line['text'] !== '')
				$parts[] = (string) $line['text'];
		}

		return implode(' / ', $parts);
	}

	/**
	 * Текст строк табло указанного положения.
	 *
	 * @param  array  $state
	 * @param  string $position top | bottom
	 * @return string
	 */
	public static function position_text(array $state, $position)
	{
		$parts = array();

		foreach ((isset($state['lines']) AND is_array($state['lines'])) ? $state['lines'] : array() as $line)
		{
			if (isset($line['position']) AND $line['position'] === $position
				AND isset($line['text']) AND (string) $line['text'] !== '')
			{
				$parts[] = (string) $line['text'];
			}
		}

		return implode(' / ', $parts);
	}

	/**
	 * Секунд до плановой смены рекламного показа. Только для фактически
	 * выведенных строк AdTablo; для CVS, ручного вывода и очистки — 0.
	 *
	 * @param  array   $state
	 * @param  integer $now
	 * @return integer
	 */
	public static function ends_in(array $state, $now = NULL)
	{
		if ($now === NULL)
			$now = time();

		$now  = (int) $now;
		$ends = isset($state['planned_ends_at']) ? (int) $state['planned_ends_at'] : 0;

		if (empty($state['known']) OR $ends <= $now)
			return 0;

		if ( ! isset($state['lines']) OR ! is_array($state['lines']) OR empty($state['lines']))
			return 0;

		$actual = FALSE;

		foreach ($state['lines'] as $line)
		{
			if (isset($line['source']) AND $line['source'] === 'adtablo')
			{
				$actual = TRUE;
				break;
			}
		}

		return $actual ? ($ends - $now) : 0;
	}

	/**
	 * Ключ состояния табло.
	 *
	 * @param  integer $id_tablo
	 * @return string
	 */
	protected static function state_key($id_tablo)
	{
		return self::STATE_PREFIX.(int) $id_tablo;
	}

	/**
	 * @param  array $state
	 * @param  integer $id_tablo
	 * @return array
	 */
	protected static function normalize_state(array $state, $id_tablo)
	{
		$state = array_merge(self::default_state($id_tablo), $state);

		$state['id_tablo']  = (int) $id_tablo;
		$state['known']     = ! empty($state['known']);
		$state['source']    = (string) $state['source'];
		$state['source_ref'] = is_array($state['source_ref']) ? $state['source_ref'] : array();
		$state['lines']     = is_array($state['lines']) ? $state['lines'] : array();
		$state['planned_ends_at'] = (int) $state['planned_ends_at'];

		$lines = array();

		foreach ($state['lines'] as $line)
		{
			if ( ! is_array($line))
				continue;

			$lines[] = array(
				'id_tablo'       => isset($line['id_tablo']) ? (int) $line['id_tablo'] : (int) $id_tablo,
				'screen'         => isset($line['screen']) ? (int) $line['screen'] : 0,
				'position'       => (isset($line['position']) AND $line['position'] === 'bottom') ? 'bottom' : 'top',
				'command'        => isset($line['command']) ? (string) $line['command'] : '',
				'mode'           => (isset($line['mode']) AND $line['mode'] === 'scroll') ? 'scroll' : 'fixed',
				'coordinate_hex' => isset($line['coordinate_hex']) ? (string) $line['coordinate_hex'] : '',
				'text'           => isset($line['text']) ? (string) $line['text'] : '',
				'source'         => isset($line['source']) ? (string) $line['source'] : '',
				'source_ref'     => (isset($line['source_ref']) AND is_array($line['source_ref'])) ? $line['source_ref'] : array(),
				'confirmed_at'   => isset($line['confirmed_at']) ? (int) $line['confirmed_at'] : 0,
			);
		}

		usort($lines, array('Tablo_Display', 'compare_lines'));
		$state['lines'] = $lines;

		return $state;
	}

	/**
	 * Разбор координаты команды.
	 *
	 * @param  string $coordinate
	 * @return array
	 */
	protected static function parse_coordinate($coordinate)
	{
		$coordinate = (string) $coordinate;

		$position = 'top';

		if (strlen($coordinate) > 0 AND (ord($coordinate[0]) & 0x08))
			$position = 'bottom';

		$screen = (strlen($coordinate) >= 3) ? ord($coordinate[2]) : 0;

		return array(
			'position' => $position,
			'screen'   => (int) $screen,
		);
	}

	/**
	 * WIN1251 -> UTF-8 без повторных подстановок.
	 *
	 * @param  string $text
	 * @return string
	 */
	protected static function decode_text($text)
	{
		$text = (string) $text;

		if ($text === '')
			return '';

		$result = @iconv('windows-1251', 'UTF-8', $text);

		if ($result === FALSE)
		{
			$result = mb_convert_encoding($text, 'UTF-8', 'windows-1251');
		}

		return (string) $result;
	}

	/**
	 * @param  mixed $ref
	 * @return array
	 */
	protected static function normalize_ref($ref)
	{
		if (is_array($ref))
			return $ref;

		if ($ref === NULL OR $ref === '')
			return array();

		return array('ref' => $ref);
	}

	/**
	 * Упорядочить строки: экран, затем верхняя/нижняя.
	 *
	 * @param  array $a
	 * @param  array $b
	 * @return integer
	 */
	public static function compare_lines($a, $b)
	{
		$a_screen = isset($a['screen']) ? (int) $a['screen'] : 0;
		$b_screen = isset($b['screen']) ? (int) $b['screen'] : 0;

		if ($a_screen !== $b_screen)
			return ($a_screen < $b_screen) ? -1 : 1;

		$a_position = (isset($a['position']) AND $a['position'] === 'bottom') ? 1 : 0;
		$b_position = (isset($b['position']) AND $b['position'] === 'bottom') ? 1 : 0;

		return ($a_position === $b_position) ? 0 : (($a_position < $b_position) ? -1 : 1);
	}

	/**
	 * @param  integer $id_tablo
	 * @return array
	 */
	protected static function load_locked($id_tablo)
	{
		$state = Cache::instance()->get(self::state_key($id_tablo));

		if ( ! is_array($state))
			return self::default_state($id_tablo);

		return self::normalize_state($state, $id_tablo);
	}

	/**
	 * @param  integer $id_tablo
	 * @param  array   $state
	 * @return boolean
	 */
	protected static function save_locked($id_tablo, array $state)
	{
		// 0 — без срока жизни: состояние должно пережить перезапуск и
		// оставаться доступным, пока его не перезапишет новая команда.
		$saved = Cache::instance()->set(self::state_key($id_tablo), $state, 0);

		if ( ! $saved)
			self::log_error('не удалось сохранить состояние табло #'.(int) $id_tablo);

		return (bool) $saved;
	}

	/**
	 * @param  integer $id_tablo
	 * @return void
	 */
	protected static function index_add($id_tablo)
	{
		$ids = Cache::instance()->get(self::INDEX_KEY);

		if ( ! is_array($ids))
			$ids = array();

		$ids[] = (int) $id_tablo;
		$ids   = array_values(array_unique(array_map('intval', $ids)));
		sort($ids);

		Cache::instance()->set(self::INDEX_KEY, $ids, 0);
	}

	/**
	 * @return resource|NULL
	 */
	protected static function lock()
	{
		if ( ! defined('APPPATH'))
			return NULL;

		$path = APPPATH.'cache/'.self::LOCK_FILE;

		$handle = @fopen($path, 'c+');

		if ( ! $handle)
		{
			self::log_error('не удалось открыть файл блокировки '.$path);
			return NULL;
		}

		if ( ! @flock($handle, LOCK_EX))
		{
			@fclose($handle);
			self::log_error('не удалось заблокировать '.$path);
			return NULL;
		}

		return $handle;
	}

	/**
	 * @param  resource|NULL $handle
	 * @return void
	 */
	protected static function unlock($handle)
	{
		if (is_resource($handle))
		{
			@flock($handle, LOCK_UN);
			@fclose($handle);
		}
	}

	/**
	 * @param  string $message
	 * @return void
	 */
	protected static function log_error($message)
	{
		try
		{
			if (class_exists('Kohana', FALSE) AND class_exists('Log') AND Kohana::$log)
			{
				Kohana::$log->add(Log::ERROR, 'Tablo_Display: '.$message);
			}
		}
		catch (Exception $e)
		{
			// Ошибка логирования не должна влиять на вывод на табло.
		}
	}
}
