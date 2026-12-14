<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Схема БД AdTablo: установка таблиц и демонстрационных данных.
 *
 * DDL хранится в modules/adtablo/sql/adtablo_firebird.sql (тот же файл можно
 * выполнить в isql). Установка идемпотентна: существующие объекты
 * пропускаются, поэтому страницу "Установка" можно открывать повторно.
 *
 * @package    adtablo
 * @category   Schema
 */
class Adtablo_Schema
{
	/** @var array|NULL */
	protected static $_installed = NULL;

	/** @var array */
	public static $tables = array('AD_SETTING', 'AD_MESSAGES', 'AD_TASKLIST', 'AD_LOG');

	/**
	 * Путь к SQL-скрипту.
	 *
	 * @return string
	 */
	public static function sql_path()
	{
		return MODPATH.'adtablo/sql/adtablo_firebird.sql';
	}

	/**
	 * Разобрать SQL-скрипт на отдельные операторы (с учётом SET TERM).
	 *
	 * @return array
	 */
	public static function statements()
	{
		$file = Adtablo_Schema::sql_path();

		if ( ! is_file($file))
			return array();

		$term    = ';';
		$buffer  = '';
		$result  = array();

		foreach (file($file, FILE_IGNORE_NEW_LINES) as $line)
		{
			$trim = trim($line);

			if (preg_match('/^SET\s+TERM\s+(\S+)\s+(\S+)\s*$/i', $trim, $match))
			{
				$term = $match[1];
				continue;
			}

			if ($term === '^' AND substr($trim, -1) === '^')
			{
				$buffer .= substr($line, 0, strrpos($line, '^'));

				$statement = trim($buffer);
				$buffer    = '';

				// Убираем строки комментариев, чтобы драйвер не разбирал их.
				$statement = preg_replace('/^\s*--.*$/m', '', $statement);
				$statement = trim($statement);

				if ($statement !== '')
				{
					$result[] = $statement;
				}

				continue;
			}

			$buffer .= $line."\n";
		}

		return $result;
	}

	/**
	 * Установлены ли все таблицы модуля.
	 *
	 * @return boolean
	 */
	public static function installed()
	{
		if (Adtablo_Schema::$_installed === NULL)
		{
			Adtablo_Schema::$_installed = (count(Adtablo_Schema::missing()) === 0);
		}

		return Adtablo_Schema::$_installed;
	}

	/**
	 * Список отсутствующих таблиц.
	 *
	 * @return array
	 */
	public static function missing()
	{
		$missing = array();

		foreach (Adtablo_Schema::$tables as $table)
		{
			if ( ! Adtablo_Schema::exists_table($table))
			{
				$missing[] = $table;
			}
		}

		return $missing;
	}

	/**
	 * @param  string $table
	 * @return boolean
	 */
	public static function exists_table($table)
	{
		return (bool) Adtablo_Db::value(
			'SELECT COUNT(*) FROM RDB$RELATIONS WHERE RDB$RELATION_NAME = ?',
			array(strtoupper($table))
		);
	}

	/**
	 * @param  string $generator
	 * @return boolean
	 */
	public static function exists_generator($generator)
	{
		return (bool) Adtablo_Db::value(
			'SELECT COUNT(*) FROM RDB$GENERATORS WHERE RDB$GENERATOR_NAME = ?',
			array(strtoupper($generator))
		);
	}

	/**
	 * @param  string $trigger
	 * @return boolean
	 */
	public static function exists_trigger($trigger)
	{
		return (bool) Adtablo_Db::value(
			'SELECT COUNT(*) FROM RDB$TRIGGERS WHERE RDB$TRIGGER_NAME = ?',
			array(strtoupper($trigger))
		);
	}

	/**
	 * @param  string $index
	 * @return boolean
	 */
	public static function exists_index($index)
	{
		return (bool) Adtablo_Db::value(
			'SELECT COUNT(*) FROM RDB$INDICES WHERE RDB$INDEX_NAME = ?',
			array(strtoupper($index))
		);
	}

	/**
	 * Создать отсутствующие объекты и заполнить демонстрационные данные.
	 *
	 * @return array  список array('sql', 'status', 'message')
	 */
	public static function install()
	{
		$log = array();

		foreach (Adtablo_Schema::statements() as $statement)
		{
			if ( ! preg_match('/^CREATE\s+(TABLE|GENERATOR|TRIGGER|INDEX)\s+([A-Z0-9_$]+)/i', $statement, $match))
			{
				// INSERT-ы из скрипта выполняет seed(): так проще проверять дубли.
				continue;
			}

			$type = strtoupper($match[1]);
			$name = strtoupper($match[2]);

			$exists = FALSE;

			switch ($type)
			{
				case 'TABLE':
					$exists = Adtablo_Schema::exists_table($name);
				break;
				case 'GENERATOR':
					$exists = Adtablo_Schema::exists_generator($name);
				break;
				case 'TRIGGER':
					$exists = Adtablo_Schema::exists_trigger($name);
				break;
				case 'INDEX':
					$exists = Adtablo_Schema::exists_index($name);
				break;
			}

			if ($exists)
			{
				$log[] = array('sql' => $type.' '.$name, 'status' => 'skip', 'message' => 'уже существует');
				continue;
			}

			try
			{
				Adtablo_Db::exec($statement);
				$log[] = array('sql' => $type.' '.$name, 'status' => 'ok', 'message' => 'создано');
			}
			catch (Exception $e)
			{
				$log[] = array('sql' => $type.' '.$name, 'status' => 'error', 'message' => $e->getMessage());
			}
		}

		Adtablo_Schema::$_installed = NULL;

		$log = array_merge($log, Adtablo_Schema::seed());

		return $log;
	}

	/**
	 * Начальные параметры и демонстрационные данные.
	 *
	 * @return array
	 */
	public static function seed()
	{
		$log = array();

		$settings = array(
			'Duration'       => '60',
			'DefaultTablo'   => '2',
			'Enabled'        => '1',
			'DryRun'         => '0',
			'CheckInterval'  => '1',
			'TabloBusyTtl'   => '40',
		);

		foreach ($settings as $name => $value)
		{
			$exists = Adtablo_Db::value('SELECT COUNT(*) FROM AD_SETTING WHERE SETTING_NAME = ?', array($name));

			if ($exists)
				continue;

			try
			{
				Adtablo_Db::exec(
					'INSERT INTO AD_SETTING (SETTING_NAME, SETTING_VALUE, UPDATED_AT) VALUES (?, ?, ?)',
					array($name, $value, date('Y-m-d H:i:s'))
				);
				$log[] = array('sql' => 'SETTING '.$name, 'status' => 'ok', 'message' => 'добавлено');
			}
			catch (Exception $e)
			{
				$log[] = array('sql' => 'SETTING '.$name, 'status' => 'error', 'message' => $e->getMessage());
			}
		}

		// Демонстрационные тексты из ТЗ (таблица 2).
		if ( ! Adtablo_Db::value('SELECT COUNT(*) FROM AD_MESSAGES'))
		{
			$messages = array(
				1  => array('%date : %time', ''),
				14 => array('Аренда машиномест тлф. 8-123-456-7890', '{color:#ffffff}'),
				15 => array('Продажа машиномест тлф. 9-098-765-4321', ''),
				16 => array('Фитнес скидки 25%', ''),
				17 => array('Сдам в аренду машиноместо.', ''),
			);

			foreach ($messages as $id => $message)
			{
				try
				{
					Adtablo_Db::exec(
						'INSERT INTO AD_MESSAGES (ID, MESS, PARAMS) VALUES (?, ?, ?)',
						array($id, Adtablo_Text::to_db($message[0]), Adtablo_Text::to_db($message[1]))
					);
				}
				catch (Exception $e)
				{
					$log[] = array('sql' => 'MESSAGE '.$id, 'status' => 'error', 'message' => $e->getMessage());
				}
			}

			Adtablo_Schema::sync_generator('GEN_AD_MESSAGES_ID', 'AD_MESSAGES');
			$log[] = array('sql' => 'MESSAGES', 'status' => 'ok', 'message' => 'добавлены тексты из ТЗ');
		}

		// Демонстрационное расписание из ТЗ (таблица 3).
		if ( ! Adtablo_Db::value('SELECT COUNT(*) FROM AD_TASKLIST'))
		{
			$tasks = array(
				array(1,   1,  '2027-01-01', '2027-12-31', '00:00', '23:59:59', 1, 60,  2),
				array(127, 14, '2027-01-05', '2027-01-31', '08:00', '17:00', 1, 60,  2),
				array(128, 15, '2027-01-01', '2027-01-05', '04:00', '23:00', 1, 30,  2),
				array(129, 16, '2027-01-03', '2027-01-31', '17:00', '19:00', 1, 120, 2),
			);

			foreach ($tasks as $task)
			{
				try
				{
					Adtablo_Db::exec(
						'INSERT INTO AD_TASKLIST (ID, ID_MESS, STARTDATE, STOPDATE, STARTTIME, STOPTIME, ISACTIVE, DURATION, ID_TABLO)'
						.' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
						$task
					);
				}
				catch (Exception $e)
				{
					$log[] = array('sql' => 'TASK '.$task[0], 'status' => 'error', 'message' => $e->getMessage());
				}
			}

			Adtablo_Schema::sync_generator('GEN_AD_TASKLIST_ID', 'AD_TASKLIST');
			$log[] = array('sql' => 'TASKS', 'status' => 'ok', 'message' => 'добавлено расписание из ТЗ');
		}

		return $log;
	}

	/**
	 * Поднять генератор до MAX(ID) таблицы.
	 *
	 * @param string $generator
	 * @param string $table
	 * @return void
	 */
	public static function sync_generator($generator, $table)
	{
		$max = (int) Adtablo_Db::value('SELECT MAX(ID) FROM '.$table);

		if ($max < 1)
			return;

		$current = (int) Adtablo_Db::value(
			'SELECT GEN_ID('.$generator.', 0) AS ID FROM RDB$DATABASE'
		);

		if ($current >= $max)
			return;

		$value = $max - $current;

		// Увеличиваем генератор только вперёд.
		Adtablo_Db::value('SELECT GEN_ID('.$generator.', '.$value.') AS ID FROM RDB$DATABASE');
	}
}
