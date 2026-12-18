<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Расписание показа рекламы (таблица AD_TASKLIST / ad_taskList).
 *
 * ID_TABLO - идентификатор табло, совпадает с HL_PARAM.ID.
 * Одна задача описывает: какой текст, в какие даты и часы, как долго и на
 * какое табло выводить.
 *
 * @package    adtablo
 * @category   Tasks
 */
class Adtablo_Tasks
{
	/**
	 * Все задачи с текстами.
	 *
	 * @return array
	 */
	public static function all()
	{
		$rows = Adtablo_Db::rows(
			'SELECT t.ID, t.ID_MESS, t.STARTDATE, t.STOPDATE, t.STARTTIME, t.STOPTIME,'
			.' t.ISACTIVE, t.DURATION, t.ID_TABLO, m.MESS_TOP, m.PARAMS_TOP, m.MESS_BOTTOM, m.PARAMS_BOTTOM'
			.' FROM AD_TASKLIST t'
			.' LEFT JOIN AD_MESSAGES m ON m.ID = t.ID_MESS'
			.' ORDER BY t.ID'
		);

		return Adtablo_Tasks::prepare($rows);
	}

	/**
	 * Одна задача.
	 *
	 * @param  integer $id
	 * @return array|NULL
	 */
	public static function find($id)
	{
		$row = Adtablo_Db::row(
			'SELECT t.ID, t.ID_MESS, t.STARTDATE, t.STOPDATE, t.STARTTIME, t.STOPTIME,'
			.' t.ISACTIVE, t.DURATION, t.ID_TABLO, m.MESS_TOP, m.PARAMS_TOP, m.MESS_BOTTOM, m.PARAMS_BOTTOM'
			.' FROM AD_TASKLIST t'
			.' LEFT JOIN AD_MESSAGES m ON m.ID = t.ID_MESS'
			.' WHERE t.ID = ?',
			array((int) $id)
		);

		if ($row === NULL)
			return NULL;

		$rows = Adtablo_Tasks::prepare(array($row));

		return $rows[0];
	}

	/**
	 * Активные на текущий момент задачи для табло.
	 *
	 * @param  integer $id_tablo
	 * @param  integer $now
	 * @return array
	 */
	public static function active_for($id_tablo, $now = NULL)
	{
		if ($now === NULL)
			$now = time();

		$rows = Adtablo_Db::rows(
			'SELECT t.ID, t.ID_MESS, t.STARTDATE, t.STOPDATE, t.STARTTIME, t.STOPTIME,'
			.' t.ISACTIVE, t.DURATION, t.ID_TABLO, m.MESS_TOP, m.PARAMS_TOP, m.MESS_BOTTOM, m.PARAMS_BOTTOM'
			.' FROM AD_TASKLIST t'
			.' LEFT JOIN AD_MESSAGES m ON m.ID = t.ID_MESS'
			.' WHERE t.ISACTIVE = 1 AND t.ID_TABLO = ?'
			.' ORDER BY t.ID',
			array((int) $id_tablo)
		);

		$tasks = Adtablo_Tasks::prepare($rows);
		$result = array();

		foreach ($tasks as $task)
		{
			if ($task['ID_MESS'] AND Adtablo_Tasks::is_due($task, $now))
			{
				$result[] = $task;
			}
		}

		return $result;
	}

	/**
	 * Попадает ли задача в дату/время.
	 *
	 * @param  array   $task
	 * @param  integer $now
	 * @return boolean
	 */
	public static function is_due(array $task, $now = NULL)
	{
		if ($now === NULL)
			$now = time();

		$date = date('Y-m-d', $now);
		$time = date('H:i:s', $now);

		$start_date = Adtablo_Tasks::date_value(Arr::get($task, 'STARTDATE', ''));
		$stop_date  = Adtablo_Tasks::date_value(Arr::get($task, 'STOPDATE', ''));

		if ($start_date !== '' AND $date < $start_date)
			return FALSE;

		if ($stop_date !== '' AND $date > $stop_date)
			return FALSE;

		$start_time = Adtablo_Tasks::time_value(Arr::get($task, 'STARTTIME', ''), '00:00:00');
		$stop_time  = Adtablo_Tasks::time_value(Arr::get($task, 'STOPTIME', ''), '23:59:59');

		if ($start_time <= $stop_time)
		{
			return ($time >= $start_time AND $time <= $stop_time);
		}

		// Переход через полночь: 22:00 - 06:00.
		return ($time >= $start_time OR $time <= $stop_time);
	}

	/**
	 * Сохранить задачу.
	 *
	 * @param  array $data
	 * @return integer идентификатор
	 */
	public static function save(array $data)
	{
		$id = (int) Arr::get($data, 'ID', 0);

		$values = array(
			(int) Arr::get($data, 'ID_MESS', 0),
			Adtablo_Tasks::date_value(Arr::get($data, 'STARTDATE', '')),
			Adtablo_Tasks::date_value(Arr::get($data, 'STOPDATE', '')),
			Adtablo_Tasks::time_value(Arr::get($data, 'STARTTIME', ''), '00:00:00'),
			Adtablo_Tasks::time_value(Arr::get($data, 'STOPTIME', ''), '23:59:59'),
			Arr::get($data, 'ISACTIVE', 1) ? 1 : 0,
			max(1, (int) Arr::get($data, 'DURATION', 0)),
			(int) Arr::get($data, 'ID_TABLO', 0),
		);

		if ($id > 0)
		{
			$values[] = $id;

			Adtablo_Db::exec(
				'UPDATE AD_TASKLIST SET ID_MESS = ?, STARTDATE = ?, STOPDATE = ?, STARTTIME = ?,'
				.' STOPTIME = ?, ISACTIVE = ?, DURATION = ?, ID_TABLO = ? WHERE ID = ?',
				$values
			);
		}
		else
		{
			$id = Adtablo_Db::next_id('GEN_AD_TASKLIST_ID');

			array_unshift($values, $id);

			Adtablo_Db::exec(
				'INSERT INTO AD_TASKLIST (ID, ID_MESS, STARTDATE, STOPDATE, STARTTIME, STOPTIME,'
				.' ISACTIVE, DURATION, ID_TABLO) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
				$values
			);
		}

		return $id;
	}

	/**
	 * Удалить задачу.
	 *
	 * @param  integer $id
	 * @return void
	 */
	public static function delete($id)
	{
		Adtablo_Db::exec('DELETE FROM AD_TASKLIST WHERE ID = ?', array((int) $id));
	}

	/**
	 * Переключить активность.
	 *
	 * @param  integer $id
	 * @return void
	 */
	public static function toggle($id)
	{
		Adtablo_Db::exec(
			'UPDATE AD_TASKLIST SET ISACTIVE = CASE WHEN ISACTIVE = 1 THEN 0 ELSE 1 END WHERE ID = ?',
			array((int) $id)
		);
	}

	/**
	 * Нормализация строк БД.
	 *
	 * @param  array $rows
	 * @return array
	 */
	protected static function prepare(array $rows)
	{
		$result = array();

		foreach ($rows as $row)
		{
			$top_text   = Adtablo_Text::from_db(Arr::get($row, 'MESS_TOP', ''));
			$top_params = Adtablo_Text::from_db(Arr::get($row, 'PARAMS_TOP', ''));
			$bottom_text   = Adtablo_Text::from_db(Arr::get($row, 'MESS_BOTTOM', ''));
			$bottom_params = Adtablo_Text::from_db(Arr::get($row, 'PARAMS_BOTTOM', ''));

			$top_parsed    = Adtablo_Text::parse_params($top_params, 'fixed');
			$bottom_parsed = Adtablo_Text::parse_params($bottom_params, 'scroll');

			$result[] = array(
				'ID'        => (int) $row['ID'],
				'ID_MESS'   => (int) $row['ID_MESS'],
				'STARTDATE' => Adtablo_Tasks::date_value($row['STARTDATE']),
				'STOPDATE'  => Adtablo_Tasks::date_value($row['STOPDATE']),
				'STARTTIME' => Adtablo_Tasks::time_value($row['STARTTIME'], ''),
				'STOPTIME'  => Adtablo_Tasks::time_value($row['STOPTIME'], ''),
				'ISACTIVE'  => (int) $row['ISACTIVE'],
				'DURATION'  => (int) $row['DURATION'],
				'ID_TABLO'  => (int) $row['ID_TABLO'],
				'TOP_TEXT'   => $top_text,
				'TOP_PARAMS' => $top_params,
				'TOP_MODE'   => $top_parsed['mode'],
				'TOP_FORMAT' => $top_parsed['format'],
				'BOTTOM_TEXT'   => $bottom_text,
				'BOTTOM_PARAMS' => $bottom_params,
				'BOTTOM_MODE'   => $bottom_parsed['mode'],
				'BOTTOM_FORMAT' => $bottom_parsed['format'],
				'TEXT'      => Adtablo_Text::lines_text($top_text, $bottom_text),
			);
		}

		return $result;
	}

	/**
	 * Дата в Y-m-d.
	 *
	 * @param  mixed $value
	 * @return string
	 */
	public static function date_value($value)
	{
		$value = trim((string) $value);

		if ($value === '' OR $value === '0000-00-00')
			return '';

		$time = strtotime($value);

		if ($time === FALSE)
			return '';

		return date('Y-m-d', $time);
	}

	/**
	 * Время в H:i:s.
	 *
	 * @param  mixed  $value
	 * @param  string $default
	 * @return string
	 */
	public static function time_value($value, $default = '')
	{
		$value = trim((string) $value);

		if ($value === '')
			return $default;

		if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?/', $value, $match))
		{
			return sprintf('%02d:%02d:%02d',
				min(23, (int) $match[1]),
				min(59, (int) $match[2]),
				isset($match[3]) ? min(59, (int) $match[3]) : 0
			);
		}

		return $default;
	}

	/**
	 * Ближайший будущий старт задачи (для подсказки на панели).
	 *
	 * @param  array   $tasks
	 * @param  integer $now
	 * @return integer|NULL метка времени
	 */
	public static function next_start(array $tasks, $now = NULL)
	{
		if ($now === NULL)
			$now = time();

		$today = date('Y-m-d', $now);
		$best  = NULL;

		foreach ($tasks as $task)
		{
			if (empty($task['ISACTIVE']) OR empty($task['ID_MESS']))
				continue;

			$start_date = Arr::get($task, 'STARTDATE', '');
			$start_time = Adtablo_Tasks::time_value(Arr::get($task, 'STARTTIME', ''), '00:00:00');

			$candidates = array();

			if ($start_date !== '' AND $start_date > $today)
			{
				$candidates[] = $start_date.' '.$start_time;
			}
			else
			{
				// Сегодняшний старт, если он ещё впереди.
				$today_ts = strtotime($today.' '.$start_time);

				if ($today_ts !== FALSE AND $today_ts > $now)
				{
					$candidates[] = date('Y-m-d H:i:s', $today_ts);
				}
				else
				{
					$candidates[] = date('Y-m-d', strtotime('+1 day')).' '.$start_time;
				}
			}

			foreach ($candidates as $candidate)
			{
				$ts = strtotime($candidate);

				if ($ts === FALSE OR $ts <= $now)
					continue;

				$stop_date = Arr::get($task, 'STOPDATE', '');

				if ($stop_date !== '' AND date('Y-m-d', $ts) > $stop_date)
					continue;

				if ($best === NULL OR $ts < $best)
				{
					$best = $ts;
				}
			}
		}

		return $best;
	}

	/**
	 * Человекочитаемый интервал дат.
	 *
	 * @param  array $task
	 * @return string
	 */
	public static function dates_text(array $task)
	{
		$start = Arr::get($task, 'STARTDATE', '');
		$stop  = Arr::get($task, 'STOPDATE', '');

		if ($start === '' AND $stop === '')
			return 'всегда';

		if ($start === '')
			return 'до '.date('d.m.Y', strtotime($stop));

		if ($stop === '')
			return 'с '.date('d.m.Y', strtotime($start));

		return date('d.m.Y', strtotime($start)).' - '.date('d.m.Y', strtotime($stop));
	}

	/**
	 * Человекочитаемый интервал времени.
	 *
	 * @param  array $task
	 * @return string
	 */
	public static function times_text(array $task)
	{
		$start = substr((string) Arr::get($task, 'STARTTIME', ''), 0, 5);
		$stop  = substr((string) Arr::get($task, 'STOPTIME', ''), 0, 5);

		if ($start === '' AND $stop === '')
			return 'круглосуточно';

		return ($start ?: '00:00').' - '.($stop ?: '23:59');
	}
}
