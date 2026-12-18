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
	 * Обязательные колонки таблиц (для обновления уже установленных таблиц).
	 *
	 * @var array
	 */
	public static $columns = array(
		'AD_MESSAGES' => array('MESS_TOP', 'PARAMS_TOP', 'MESS_BOTTOM', 'PARAMS_BOTTOM'),
	);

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
			Adtablo_Schema::$_installed = (
				count(Adtablo_Schema::missing()) === 0
				AND count(Adtablo_Schema::missing_columns()) === 0
			);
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
	 * Список отсутствующих колонок (таблица => колонки).
	 *
	 * @return array
	 */
	public static function missing_columns()
	{
		$missing = array();

		foreach (Adtablo_Schema::$columns as $table => $columns)
		{
			if ( ! Adtablo_Schema::exists_table($table))
				continue;

			$existing = Adtablo_Schema::columns($table);
			$absent   = array();

			foreach ($columns as $column)
			{
				if ( ! in_array(strtoupper($column), $existing, TRUE))
				{
					$absent[] = $column;
				}
			}

			if ( ! empty($absent))
			{
				$missing[$table] = $absent;
			}
		}

		return $missing;
	}

	/**
	 * Список колонок таблицы (в верхнем регистре).
	 *
	 * @param  string $table
	 * @return array
	 */
	public static function columns($table)
	{
		$rows = Adtablo_Db::rows(
			'SELECT RDB$FIELD_NAME FROM RDB$RELATION_FIELDS WHERE RDB$RELATION_NAME = ? ORDER BY RDB$FIELD_POSITION',
			array(strtoupper($table))
		);

		$result = array();

		foreach ($rows as $row)
		{
			$result[] = strtoupper(trim($row['RDB$FIELD_NAME']));
		}

		return $result;
	}

	/**
	 * @param  string $table
	 * @param  string $column
	 * @return boolean
	 */
	public static function exists_column($table, $column)
	{
		return in_array(strtoupper($column), Adtablo_Schema::columns($table), TRUE);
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

		$log = array_merge($log, Adtablo_Schema::migrate());
		$log = array_merge($log, Adtablo_Schema::seed());

		return $log;
	}

	/**
	 * Обновление уже установленной БД: две строки объявления.
	 *
	 * Старые колонки AD_MESSAGES.MESS/PARAMS (одна строка) переносятся в
	 * нижнюю строку: MESS_BOTTOM = MESS, PARAMS_BOTTOM = "scroll" + старые
	 * параметры оформления. Верхняя строка остаётся пустой.
	 *
	 * @return array  журнал операций
	 */
	public static function migrate()
	{
		$log = array();

		if ( ! Adtablo_Schema::exists_table('AD_MESSAGES'))
			return $log;

		$existing = Adtablo_Schema::columns('AD_MESSAGES');

		$definitions = array(
			'MESS_TOP'      => 'VARCHAR(255) CHARACTER SET NONE',
			'PARAMS_TOP'    => 'VARCHAR(255) CHARACTER SET NONE',
			'MESS_BOTTOM'   => 'VARCHAR(255) CHARACTER SET NONE',
			'PARAMS_BOTTOM' => 'VARCHAR(255) CHARACTER SET NONE',
		);

		foreach ($definitions as $column => $ddl)
		{
			if (in_array($column, $existing, TRUE))
			{
				$log[] = array('sql' => 'COLUMN AD_MESSAGES.'.$column, 'status' => 'skip', 'message' => 'уже существует');
				continue;
			}

			try
			{
				Adtablo_Db::exec('ALTER TABLE AD_MESSAGES ADD '.$column.' '.$ddl);
				$existing[] = $column;
				$log[] = array('sql' => 'COLUMN AD_MESSAGES.'.$column, 'status' => 'ok', 'message' => 'добавлена');
			}
			catch (Exception $e)
			{
				$log[] = array('sql' => 'COLUMN AD_MESSAGES.'.$column, 'status' => 'error', 'message' => $e->getMessage());
			}
		}

		$has_legacy = (in_array('MESS', $existing, TRUE) AND in_array('PARAMS', $existing, TRUE));

		try
		{
			$fields = 'ID, MESS_TOP, PARAMS_TOP, MESS_BOTTOM, PARAMS_BOTTOM'.($has_legacy ? ', MESS, PARAMS' : '');
			$rows = Adtablo_Db::rows('SELECT '.$fields.' FROM AD_MESSAGES ORDER BY ID');

			$changed = 0;

			foreach ($rows as $row)
			{
				$id = (int) $row['ID'];

				$top_text      = (string) Arr::get($row, 'MESS_TOP', '');
				$top_params    = (string) Arr::get($row, 'PARAMS_TOP', '');
				$bottom_text   = (string) Arr::get($row, 'MESS_BOTTOM', '');
				$bottom_params = (string) Arr::get($row, 'PARAMS_BOTTOM', '');
				$old_changed   = FALSE;

				// Переносится только старая строка, если новая нижняя ещё пуста.
				if ($has_legacy AND $bottom_text === '' AND trim((string) Arr::get($row, 'MESS', '')) !== '')
				{
					$bottom_text   = (string) Arr::get($row, 'MESS', '');
					$bottom_params = (string) Arr::get($row, 'PARAMS', '');
					$old_changed   = TRUE;
				}

				if ($top_text !== '' OR $top_params !== '')
				{
					$top_params = Adtablo_Text::build_params(
						Adtablo_Text::mode($top_params, 'fixed'),
						Adtablo_Text::params_format($top_params)
					);
					$old_changed = TRUE;
				}

				if ($bottom_text !== '' OR $bottom_params !== '')
				{
					$bottom_params = Adtablo_Text::build_params(
						Adtablo_Text::mode($bottom_params, 'scroll'),
						Adtablo_Text::params_format($bottom_params)
					);
					$old_changed = TRUE;
				}

				if ( ! $old_changed)
					continue;

				if ($top_params === (string) Arr::get($row, 'PARAMS_TOP', '')
					AND $bottom_text === (string) Arr::get($row, 'MESS_BOTTOM', '')
					AND $bottom_params === (string) Arr::get($row, 'PARAMS_BOTTOM', ''))
				{
					continue;
				}

				Adtablo_Db::exec(
					'UPDATE AD_MESSAGES SET MESS_TOP = ?, PARAMS_TOP = ?, MESS_BOTTOM = ?, PARAMS_BOTTOM = ? WHERE ID = ?',
					array($top_text, $top_params, $bottom_text, $bottom_params, $id)
				);

				$changed++;
			}

			if ($changed > 0)
			{
				$log[] = array('sql' => 'MESSAGES 2 LINES', 'status' => 'ok', 'message' => 'перенесено строк: '.$changed);
			}
		}
		catch (Exception $e)
		{
			$log[] = array('sql' => 'MESSAGES 2 LINES', 'status' => 'error', 'message' => $e->getMessage());
		}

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
			'TopLineParams'    => 'fixed',
			'BottomLineParams' => 'scroll',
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
			// ID => array(верхний текст, режим верхней строки, параметры оформления,
			//             нижний текст, режим нижней строки, параметры оформления)
			$messages = array(
				1  => array('%date : %time', 'fixed', '', '', 'scroll', ''),
				14 => array('8-123-456-7890', 'fixed', '', 'Аренда машиномест', 'scroll', '{color:#ffffff}'),
				15 => array('9-098-765-4321', 'fixed', '', 'Продажа машиномест', 'scroll', ''),
				16 => array('', 'fixed', '', 'Фитнес скидки 25%', 'scroll', ''),
				17 => array('', 'fixed', '', 'Сдам в аренду машиноместо.', 'scroll', ''),
			);

			foreach ($messages as $id => $message)
			{
				try
				{
					Adtablo_Db::exec(
						'INSERT INTO AD_MESSAGES (ID, MESS_TOP, PARAMS_TOP, MESS_BOTTOM, PARAMS_BOTTOM) VALUES (?, ?, ?, ?, ?)',
						array(
							$id,
							Adtablo_Text::to_db($message[0]),
							Adtablo_Text::to_db(Adtablo_Text::build_params($message[1], $message[2])),
							Adtablo_Text::to_db($message[3]),
							Adtablo_Text::to_db(Adtablo_Text::build_params($message[4], $message[5])),
						)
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
