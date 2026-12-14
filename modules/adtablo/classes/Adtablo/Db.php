<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Доступ к базе данных СКУД для таблиц AdTablo.
 *
 * Используется то же подключение, что и у модуля ver30 ('fb' => ODBC:HL),
 * но через подготовленные PDO-запросы: Firebird/InterBase не поддерживает
 * CAST(? AS DATE) в ODBC-драйвере Gemini, поэтому значения передаются
 * обычными позиционными параметрами (драйвер сам приводит типы).
 *
 * @package    adtablo
 * @category   Database
 */
class Adtablo_Db
{
	/** @var PDO */
	protected static $_pdo = NULL;

	/**
	 * @return PDO
	 * @throws Kohana_Exception
	 */
	public static function pdo()
	{
		if (Adtablo_Db::$_pdo === NULL)
		{
			$group  = Kohana::$config->load('adtablo')->get('database', 'fb');
			$config = Kohana::$config->load('database')->get($group);

			if (empty($config['connection']['dsn']))
			{
				throw new Kohana_Exception('AdTablo: не найдена группа подключения БД ":group"',
					array(':group' => $group));
			}

			$connection = $config['connection'];

			try
			{
				Adtablo_Db::$_pdo = new PDO(
					$connection['dsn'],
					isset($connection['username']) ? $connection['username'] : '',
					isset($connection['password']) ? $connection['password'] : '',
					array(
						PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
						PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
					)
				);
			}
			catch (PDOException $e)
			{
				throw new Kohana_Exception('AdTablo: нет подключения к БД (:message)',
					array(':message' => $e->getMessage()));
			}
		}

		return Adtablo_Db::$_pdo;
	}

	/**
	 * Выполнить запрос и вернуть все строки.
	 *
	 * @param  string $sql
	 * @param  array  $params
	 * @return array
	 */
	public static function rows($sql, array $params = array())
	{
		$stmt = Adtablo_Db::pdo()->prepare($sql);
		$stmt->execute($params);

		return $stmt->fetchAll();
	}

	/**
	 * Первая строка или NULL.
	 *
	 * @param  string $sql
	 * @param  array  $params
	 * @return array|NULL
	 */
	public static function row($sql, array $params = array())
	{
		$stmt = Adtablo_Db::pdo()->prepare($sql);
		$stmt->execute($params);
		$row = $stmt->fetch();

		return ($row === FALSE) ? NULL : $row;
	}

	/**
	 * Первое значение первой строки или NULL.
	 *
	 * @param  string $sql
	 * @param  array  $params
	 * @return mixed
	 */
	public static function value($sql, array $params = array())
	{
		$stmt = Adtablo_Db::pdo()->prepare($sql);
		$stmt->execute($params);
		$row = $stmt->fetch(PDO::FETCH_NUM);

		return ($row === FALSE) ? NULL : $row[0];
	}

	/**
	 * INSERT/UPDATE/DELETE. Возвращает число затронутых строк.
	 *
	 * @param  string $sql
	 * @param  array  $params
	 * @return integer
	 */
	public static function exec($sql, array $params = array())
	{
		$stmt = Adtablo_Db::pdo()->prepare($sql);
		$stmt->execute($params);

		return $stmt->rowCount();
	}

	/**
	 * Следующий идентификатор генератора.
	 *
	 * @param  string $generator
	 * @return integer
	 */
	public static function next_id($generator)
	{
		if ( ! preg_match('/^[A-Z0-9_]+$/i', $generator))
		{
			throw new Kohana_Exception('AdTablo: недопустимое имя генератора :name',
				array(':name' => $generator));
		}

		return (int) Adtablo_Db::value('SELECT GEN_ID('.$generator.', 1) AS ID FROM RDB$DATABASE');
	}
}
