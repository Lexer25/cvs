<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Рекламные тексты (таблица AD_MESSAGES / ad_messages).
 *
 * Наружу (в интерфейс) отдаются строки в UTF-8 с ключами TEXT и PARAMS.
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
			'SELECT m.ID, m.MESS, m.PARAMS,'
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
			'SELECT ID, MESS, PARAMS FROM AD_MESSAGES WHERE ID = ?',
			array((int) $id)
		);

		if ($row === NULL)
			return NULL;

		$rows = Adtablo_Messages::prepare(array($row));

		return $rows[0];
	}

	/**
	 * Сохранить текст.
	 *
	 * @param  integer $id
	 * @param  string  $text   UTF-8
	 * @param  string  $params UTF-8
	 * @return integer идентификатор
	 */
	public static function save($id, $text, $params)
	{
		$id     = (int) $id;
		$text   = trim($text);
		$params = trim($params);

		$raw_text   = Adtablo_Text::to_db($text);
		$raw_params = Adtablo_Text::to_db($params);

		if ($id > 0)
		{
			Adtablo_Db::exec(
				'UPDATE AD_MESSAGES SET MESS = ?, PARAMS = ? WHERE ID = ?',
				array($raw_text, $raw_params, $id)
			);
		}
		else
		{
			$id = Adtablo_Db::next_id('GEN_AD_MESSAGES_ID');

			Adtablo_Db::exec(
				'INSERT INTO AD_MESSAGES (ID, MESS, PARAMS) VALUES (?, ?, ?)',
				array($id, $raw_text, $raw_params)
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
			$result[] = array(
				'ID'         => (int) $row['ID'],
				'TEXT'       => Adtablo_Text::from_db(Arr::get($row, 'MESS', '')),
				'PARAMS'     => Adtablo_Text::from_db(Arr::get($row, 'PARAMS', '')),
				'TASK_COUNT' => (int) Arr::get($row, 'TASK_COUNT', 0),
			);
		}

		return $result;
	}
}
