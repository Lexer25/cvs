<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Рекламные тексты (таблица AD_MESSAGES / ad_messages).
 *
 * Каждое объявление состоит из двух строк: TOP (верхняя) и BOTTOM (нижняя).
 * У каждой строки свой текст и свои параметры PARAMS_TOP / PARAMS_BOTTOM
 * (режим вывода fixed/scroll и параметры оформления).
 * Наружу (в интерфейс) строки отдаются в UTF-8.
 *
 * @package    adtablo
 * @category   Messages
 */
class Adtablo_Messages
{
	/**
	 * Все тексты.
	 *
	 * @return array
	 */
	public static function all()
	{
		$rows = Adtablo_Db::rows(
			'SELECT m.ID, m.MESS_TOP, m.PARAMS_TOP, m.MESS_BOTTOM, m.PARAMS_BOTTOM,'
			.' (SELECT COUNT(*) FROM AD_TASKLIST t WHERE t.ID_MESS = m.ID) AS TASK_COUNT'
			.' FROM AD_MESSAGES m ORDER BY m.ID'
		);

		return Adtablo_Messages::prepare($rows);
	}

	/**
	 * Один текст.
	 *
	 * @param  integer $id
	 * @return array|NULL
	 */
	public static function find($id)
	{
		$row = Adtablo_Db::row(
			'SELECT ID, MESS_TOP, PARAMS_TOP, MESS_BOTTOM, PARAMS_BOTTOM FROM AD_MESSAGES WHERE ID = ?',
			array((int) $id)
		);

		if ($row === NULL)
			return NULL;

		$rows = Adtablo_Messages::prepare(array($row));

		return $rows[0];
	}

	/**
	 * Сохранить объявление (две строки).
	 *
	 * @param  integer $id
	 * @param  array   $data ключи TOP_TEXT, TOP_MODE, TOP_FORMAT, BOTTOM_TEXT, BOTTOM_MODE, BOTTOM_FORMAT
	 * @return integer идентификатор
	 */
	public static function save($id, array $data)
	{
		$id = (int) $id;

		$top_text      = trim((string) Arr::get($data, 'TOP_TEXT', ''));
		$bottom_text   = trim((string) Arr::get($data, 'BOTTOM_TEXT', ''));
		$top_params    = Adtablo_Text::build_params(
			Arr::get($data, 'TOP_MODE', 'fixed'),
			Arr::get($data, 'TOP_FORMAT', '')
		);
		$bottom_params = Adtablo_Text::build_params(
			Arr::get($data, 'BOTTOM_MODE', 'scroll'),
			Arr::get($data, 'BOTTOM_FORMAT', '')
		);

		$raw_top_text      = Adtablo_Text::to_db($top_text);
		$raw_top_params    = Adtablo_Text::to_db($top_params);
		$raw_bottom_text   = Adtablo_Text::to_db($bottom_text);
		$raw_bottom_params = Adtablo_Text::to_db($bottom_params);

		if ($id > 0)
		{
			Adtablo_Db::exec(
				'UPDATE AD_MESSAGES SET MESS_TOP = ?, PARAMS_TOP = ?, MESS_BOTTOM = ?, PARAMS_BOTTOM = ? WHERE ID = ?',
				array($raw_top_text, $raw_top_params, $raw_bottom_text, $raw_bottom_params, $id)
			);
		}
		else
		{
			$id = Adtablo_Db::next_id('GEN_AD_MESSAGES_ID');

			Adtablo_Db::exec(
				'INSERT INTO AD_MESSAGES (ID, MESS_TOP, PARAMS_TOP, MESS_BOTTOM, PARAMS_BOTTOM) VALUES (?, ?, ?, ?, ?)',
				array($id, $raw_top_text, $raw_top_params, $raw_bottom_text, $raw_bottom_params)
			);
		}

		return $id;
	}

	/**
	 * Удалить текст, если он не используется в расписании.
	 *
	 * @param  integer $id
	 * @return array ошибки (пустой массив - удалено)
	 */
	public static function delete($id)
	{
		$id = (int) $id;
		$used = Adtablo_Db::value(
			'SELECT COUNT(*) FROM AD_TASKLIST WHERE ID_MESS = ?',
			array($id)
		);

		if ($used)
		{
			return array('Текст используется в задачах расписания ('.$used.'). Сначала удалите или измените эти задачи.');
		}

		Adtablo_Db::exec('DELETE FROM AD_MESSAGES WHERE ID = ?', array($id));

		return array();
	}

	/**
	 * Преобразование строк БД в UTF-8.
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
				'ID'         => (int) $row['ID'],
				'TOP_TEXT'   => $top_text,
				'TOP_PARAMS' => $top_params,
				'TOP_MODE'   => $top_parsed['mode'],
				'TOP_FORMAT' => $top_parsed['format'],
				'BOTTOM_TEXT'   => $bottom_text,
				'BOTTOM_PARAMS' => $bottom_params,
				'BOTTOM_MODE'   => $bottom_parsed['mode'],
				'BOTTOM_FORMAT' => $bottom_parsed['format'],
				'TEXT'       => Adtablo_Text::lines_text($top_text, $bottom_text),
				'TASK_COUNT' => (int) Arr::get($row, 'TASK_COUNT', 0),
			);
		}

		return $result;
	}
}
