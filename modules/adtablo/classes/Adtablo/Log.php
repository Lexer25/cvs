<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Журнал вывода на табло (таблица AD_LOG / ad_log).
 *
 * Запись создаётся при выводе рекламного текста (ID_TASK) или сообщения
 * внешней системы (ID_TASK = NULL, EXTERNALMESS). Если показ рекламы прерван
 * событием CVS (мьютекс табло), заполняется INTERRUPT.
 *
 * @package    adtablo
 * @category   Log
 */
class Adtablo_Log
{
	/**
	 * Зафиксировать вывод рекламного текста.
	 *
	 * @param  integer $id_task
	 * @param  integer $id_tablo
	 * @param  string  $external текст внешней системы (UTF-8) или NULL
	 * @param  integer $when
	 * @return integer идентификатор записи
	 */
	public static function start($id_task, $id_tablo, $external = NULL, $when = NULL)
	{
		if ($when === NULL)
			$when = time();

		$id = Adtablo_Db::next_id('GEN_AD_LOG_ID');

		$external = ($external === NULL OR $external === '')
			? NULL
			: Adtablo_Text::to_db($external);

		// AD_LOG.EXTERNALMESS - VARCHAR(255) CHARACTER SET NONE.
		if ($external !== NULL AND strlen($external) > 255)
		{
			$external = substr($external, 0, 255);
		}

		Adtablo_Db::exec(
			'INSERT INTO AD_LOG (ID, ID_TASK, START, EXTERNALMESS, ID_TABLO) VALUES (?, ?, ?, ?, ?)',
			array(
				$id,
				$id_task ? (int) $id_task : NULL,
				date('Y-m-d H:i:s', $when),
				$external,
				(int) $id_tablo,
			)
		);

		return $id;
	}

	/**
	 * Отметить прерывание показа событием CVS.
	 *
	 * @param  integer $id
	 * @param  integer $when
	 * @return void
	 */
	public static function interrupt($id, $when = NULL)
	{
		if ($when === NULL)
			$when = time();

		Adtablo_Db::exec(
			'UPDATE AD_LOG SET INTERRUPT = ? WHERE ID = ? AND INTERRUPT IS NULL',
			array(date('Y-m-d H:i:s', $when), (int) $id)
		);
	}

	/**
	 * Зафиксировать сообщение внешней системы (например, CVS).
	 *
	 * @param  string  $text
	 * @param  integer $id_tablo
	 * @return integer
	 */
	public static function external($text, $id_tablo)
	{
		return Adtablo_Log::start(NULL, $id_tablo, $text);
	}

	/**
	 * Записи журнала с фильтрами.
	 *
	 * @param  array   $filters from, to, tablo, task, page
	 * @param  integer $limit
	 * @return array   rows, total, page, pages
	 */
	public static function search(array $filters = array(), $limit = 50)
	{
		$where  = array('1 = 1');
		$params = array();

		$from = trim((string) Arr::get($filters, 'from', ''));

		if ($from !== '')
		{
			$where[]  = 'l.START >= ?';
			$params[] = $from.' 00:00:00';
		}

		$to = trim((string) Arr::get($filters, 'to', ''));

		if ($to !== '')
		{
			$where[]  = 'l.START <= ?';
			$params[] = $to.' 23:59:59';
		}

		$tablo = (int) Arr::get($filters, 'tablo', 0);

		if ($tablo > 0)
		{
			$where[]  = 'l.ID_TABLO = ?';
			$params[] = $tablo;
		}

		$task = (int) Arr::get($filters, 'task', 0);

		if ($task > 0)
		{
			$where[]  = 'l.ID_TASK = ?';
			$params[] = $task;
		}

		$only_external = (int) Arr::get($filters, 'external', 0);

		if ($only_external)
		{
			$where[] = 'l.EXTERNALMESS IS NOT NULL';
		}

		$where_sql = implode(' AND ', $where);

		$total = (int) Adtablo_Db::value(
			'SELECT COUNT(*) FROM AD_LOG l WHERE '.$where_sql,
			$params
		);

		$page  = max(1, (int) Arr::get($filters, 'page', 1));
		$pages = max(1, (int) ceil($total / $limit));

		if ($page > $pages)
			$page = $pages;

		$offset = ($page - 1) * $limit;

		$rows = Adtablo_Db::rows(
			'SELECT FIRST '.$limit.' SKIP '.$offset.' l.ID, l.ID_TASK, l.START, l.INTERRUPT,'
			.' l.EXTERNALMESS, l.ID_TABLO, m.MESS_TOP, m.MESS_BOTTOM'
			.' FROM AD_LOG l'
			.' LEFT JOIN AD_TASKLIST t ON t.ID = l.ID_TASK'
			.' LEFT JOIN AD_MESSAGES m ON m.ID = t.ID_MESS'
			.' WHERE '.$where_sql
			.' ORDER BY l.ID DESC',
			$params
		);

		return array(
			'rows'  => Adtablo_Log::prepare($rows),
			'total' => $total,
			'page'  => $page,
			'pages' => $pages,
		);
	}

	/**
	 * Последние записи.
	 *
	 * @param  integer $limit
	 * @return array
	 */
	public static function recent($limit = 10)
	{
		$limit = max(1, (int) $limit);

		$rows = Adtablo_Db::rows(
			'SELECT FIRST '.$limit.' l.ID, l.ID_TASK, l.START, l.INTERRUPT, l.EXTERNALMESS,'
			.' l.ID_TABLO, m.MESS_TOP, m.MESS_BOTTOM'
			.' FROM AD_LOG l'
			.' LEFT JOIN AD_TASKLIST t ON t.ID = l.ID_TASK'
			.' LEFT JOIN AD_MESSAGES m ON m.ID = t.ID_MESS'
			.' ORDER BY l.ID DESC'
		);

		return Adtablo_Log::prepare($rows);
	}

	/**
	 * Число записей за сегодня.
	 *
	 * @return integer
	 */
	public static function today_count()
	{
		return (int) Adtablo_Db::value(
			'SELECT COUNT(*) FROM AD_LOG WHERE START >= ?',
			array(date('Y-m-d').' 00:00:00')
		);
	}

	/**
	 * Удалить старые записи.
	 *
	 * @param  integer $days
	 * @return integer удалено
	 */
	public static function cleanup($days)
	{
		$days = (int) $days;

		if ($days < 1)
			return 0;

		return Adtablo_Db::exec(
			'DELETE FROM AD_LOG WHERE START < ?',
			array(date('Y-m-d H:i:s', time() - $days * 86400))
		);
	}

	/**
	 * Нормализация строк.
	 *
	 * @param  array $rows
	 * @return array
	 */
	protected static function prepare(array $rows)
	{
		$result = array();

		foreach ($rows as $row)
		{
			$start     = Adtablo_Log::timestamp(Arr::get($row, 'START', ''));
			$interrupt = Adtablo_Log::timestamp(Arr::get($row, 'INTERRUPT', ''));

			$external = Adtablo_Text::from_db(Arr::get($row, 'EXTERNALMESS', ''));

			$top    = Adtablo_Text::from_db(Arr::get($row, 'MESS_TOP', ''));
			$bottom = Adtablo_Text::from_db(Arr::get($row, 'MESS_BOTTOM', ''));

			$text = ($external !== '')
				? $external
				: Adtablo_Text::lines_text($top, $bottom);

			$duration = 0;

			if ($start !== '')
			{
				$start_ts = strtotime($start);
				$end_ts   = ($interrupt !== '') ? strtotime($interrupt) : time();

				if ($start_ts !== FALSE AND $end_ts !== FALSE AND $end_ts >= $start_ts)
				{
					$duration = $end_ts - $start_ts;
				}
			}

			$result[] = array(
				'ID'          => (int) $row['ID'],
				'ID_TASK'     => (int) $row['ID_TASK'],
				'START'       => $start,
				'INTERRUPT'   => $interrupt,
				'TEXT'        => $text,
				'ID_TABLO'    => (int) $row['ID_TABLO'],
				'EXTERNAL'    => ($external !== ''),
				'DURATION'    => $duration,
			);
		}

		return $result;
	}

	/**
	 * TIMESTAMP из БД в 'Y-m-d H:i:s'.
	 *
	 * @param  mixed $value
	 * @return string
	 */
	public static function timestamp($value)
	{
		$value = trim((string) $value);

		if ($value === '')
			return '';

		$time = strtotime($value);

		if ($time === FALSE)
			return '';

		return date('Y-m-d H:i:s', $time);
	}
}
