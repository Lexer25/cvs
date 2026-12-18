<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Параметры менеджера рекламы (таблица AD_SETTING / ad_config).
 *
 * Известные параметры редактируются на странице "Настройки"; в таблице можно
 * хранить и произвольные пары имя/значение.
 *
 * @package    adtablo
 * @category   Settings
 */
class Adtablo_Settings
{
	/** @var array|NULL */
	protected static $_cache = NULL;

	/**
	 * Описание известных параметров для формы.
	 *
	 * @return array
	 */
	public static function definitions()
	{
		return array(
			'Duration' => array(
				'label'   => 'Длительность блока по умолчанию',
				'type'    => 'int',
				'min'     => 5,
				'max'     => 3600,
				'default' => 60,
				'hint'    => 'Сколько секунд показывается рекламный текст, если в задаче не задана своя длительность.',
			),
			'DefaultTablo' => array(
				'label'   => 'Табло по умолчанию',
				'type'    => 'int',
				'min'     => 1,
				'max'     => 9999,
				'default' => 2,
				'hint'    => 'HL_PARAM.ID комплекта (ворот), если в задаче не указано табло.',
			),
			'Enabled' => array(
				'label'   => 'Реклама включена',
				'type'    => 'bool',
				'default' => 1,
				'hint'    => '0 - диспетчер не выводит рекламу и очищает табло.',
			),
			'DryRun' => array(
				'label'   => 'Тестовый режим (не отправлять на табло)',
				'type'    => 'bool',
				'default' => 0,
				'hint'    => '1 - команды не уходят на табло, но журнал и расписание работают.',
			),
			'CheckInterval' => array(
				'label'   => 'Период опроса расписания',
				'type'    => 'int',
				'min'     => 1,
				'max'     => 60,
				'default' => 1,
				'hint'    => 'Секунды между проверками расписания и мьютекса табло.',
			),
			'TabloBusyTtl' => array(
				'label'   => 'Время жизни мьютекса табло',
				'type'    => 'int',
				'min'     => 5,
				'max'     => 600,
				'default' => 40,
				'hint'    => 'Сколько секунд CVS удерживает табло после своего сообщения (по ТЗ - 40).',
			),
			'TopLineParams' => array(
				'label'   => 'Параметры верхней строки по умолчанию',
				'type'    => 'select',
				'options' => Adtablo_Text::mode_labels(),
				'default' => 'fixed',
				'hint'    => 'Режим верхней строки нового объявления: фиксированная надпись (например, номер телефона) или бегущая строка. У каждого объявления режим хранится в PARAMS_TOP.',
			),
			'BottomLineParams' => array(
				'label'   => 'Параметры нижней строки по умолчанию',
				'type'    => 'select',
				'options' => Adtablo_Text::mode_labels(),
				'default' => 'scroll',
				'hint'    => 'Режим нижней строки нового объявления: обычно бегущая строка с рекламным текстом. У каждого объявления режим хранится в PARAMS_BOTTOM.',
			),
		);
	}

	/**
	 * Сбросить кэш параметров (например, в начале тика диспетчера).
	 *
	 * @return void
	 */
	public static function reset()
	{
		Adtablo_Settings::$_cache = NULL;
	}

	/**
	 * Все параметры из БД: имя => значение.
	 *
	 * @return array
	 */
	public static function all()
	{
		if (Adtablo_Settings::$_cache === NULL)
		{
			Adtablo_Settings::$_cache = array();

			$rows = Adtablo_Db::rows('SELECT SETTING_NAME, SETTING_VALUE, UPDATED_AT FROM AD_SETTING ORDER BY SETTING_NAME');

			foreach ($rows as $row)
			{
				Adtablo_Settings::$_cache[$row['SETTING_NAME']] = $row['SETTING_VALUE'];
			}
		}

		return Adtablo_Settings::$_cache;
	}

	/**
	 * Значение параметра. Если таблицы ещё нет - значение из конфига.
	 *
	 * @param  string $name
	 * @param  mixed  $default
	 * @return mixed
	 */
	public static function get($name, $default = NULL)
	{
		if (Adtablo_Schema::installed())
		{
			$all = Adtablo_Settings::all();

			if (array_key_exists($name, $all) AND $all[$name] !== NULL AND $all[$name] !== '')
				return $all[$name];
		}

		$config = Kohana::$config->load('adtablo');

		if ($config->get($name) !== NULL)
			return $config->get($name);

		return $default;
	}

	/**
	 * Целочисленный параметр.
	 *
	 * @param  string  $name
	 * @param  integer $default
	 * @return integer
	 */
	public static function get_int($name, $default = 0)
	{
		return (int) Adtablo_Settings::get($name, $default);
	}

	/**
	 * Логический параметр.
	 *
	 * @param  string  $name
	 * @param  boolean $default
	 * @return boolean
	 */
	public static function get_bool($name, $default = FALSE)
	{
		$value = Adtablo_Settings::get($name, $default ? '1' : '0');

		return (bool) ((int) $value);
	}

	/**
	 * Сохранить параметры.
	 *
	 * @param  array $values имя => значение
	 * @return array ошибки
	 */
	public static function save(array $values)
	{
		$errors = array();
		$definitions = Adtablo_Settings::definitions();

		foreach ($values as $name => $value)
		{
			$name = trim($name);

			if ($name === '')
				continue;

			if (strlen($name) > 64)
			{
				$errors[] = 'Имя параметра "'.$name.'" длиннее 64 символов.';
				continue;
			}

			$value = trim((string) $value);

			if (isset($definitions[$name]))
			{
				$definition = $definitions[$name];

				if ($definition['type'] === 'int')
				{
					if ( ! preg_match('/^-?\d+$/', $value))
					{
						$errors[] = $definition['label'].': нужно целое число.';
						continue;
					}

					$int = (int) $value;

					if (isset($definition['min']) AND $int < $definition['min'])
					{
						$errors[] = $definition['label'].': минимум '.$definition['min'].'.';
						continue;
					}

					if (isset($definition['max']) AND $int > $definition['max'])
					{
						$errors[] = $definition['label'].': максимум '.$definition['max'].'.';
						continue;
					}

					$value = (string) $int;
				}
				elseif ($definition['type'] === 'bool')
				{
					$value = ((int) $value) ? '1' : '0';
				}
				elseif ($definition['type'] === 'select')
				{
					$options = isset($definition['options']) ? $definition['options'] : array();

					if ( ! array_key_exists($value, $options))
					{
						$errors[] = $definition['label'].': недопустимое значение.';
						continue;
					}
				}
			}

			if (strlen($value) > 255)
			{
				$errors[] = 'Значение параметра "'.$name.'" длиннее 255 символов.';
				continue;
			}

			try
			{
				$affected = Adtablo_Db::exec(
					'UPDATE AD_SETTING SET SETTING_VALUE = ?, UPDATED_AT = ? WHERE SETTING_NAME = ?',
					array($value, date('Y-m-d H:i:s'), $name)
				);

				if ($affected === 0)
				{
					$exists = Adtablo_Db::value(
						'SELECT COUNT(*) FROM AD_SETTING WHERE SETTING_NAME = ?',
						array($name)
					);

					if ($exists)
					{
						// UPDATE не изменил значений - это не ошибка.
						continue;
					}

					Adtablo_Db::exec(
						'INSERT INTO AD_SETTING (SETTING_NAME, SETTING_VALUE, UPDATED_AT) VALUES (?, ?, ?)',
						array($name, $value, date('Y-m-d H:i:s'))
					);
				}
			}
			catch (Exception $e)
			{
				$errors[] = 'Параметр "'.$name.'": '.$e->getMessage();
			}
		}

		Adtablo_Settings::$_cache = NULL;

		return $errors;
	}

	/**
	 * Удалить произвольный параметр.
	 *
	 * @param  string $name
	 * @return void
	 */
	public static function delete($name)
	{
		Adtablo_Db::exec('DELETE FROM AD_SETTING WHERE SETTING_NAME = ?', array($name));
		Adtablo_Settings::$_cache = NULL;
	}

	/**
	 * Эффективные значения для диспетчера.
	 *
	 * @return array
	 */
	public static function runtime()
	{
		$config = Kohana::$config->load('adtablo');

		$duration = Adtablo_Settings::get_int('Duration', (int) $config->get('default_duration', 60));

		if ($duration < 1)
			$duration = 60;

		return array(
			'Duration'      => $duration,
			'DefaultTablo'  => Adtablo_Settings::get_int('DefaultTablo', (int) $config->get('default_tablo', 2)),
			'Enabled'       => Adtablo_Settings::get_bool('Enabled', TRUE),
			'DryRun'        => Adtablo_Settings::get_bool('DryRun', (bool) $config->get('dry_run', FALSE)),
			'CheckInterval' => max(1, Adtablo_Settings::get_int('CheckInterval', (int) $config->get('check_interval', 1))),
			'TabloBusyTtl'  => max(5, Adtablo_Settings::get_int('TabloBusyTtl', (int) $config->get('mutex_ttl', 40))),
			'TopLineParams' => Adtablo_Text::normalize_mode(
				Adtablo_Settings::get('TopLineParams', $config->get('default_top_params', 'fixed')),
				'fixed'
			),
			'BottomLineParams' => Adtablo_Text::normalize_mode(
				Adtablo_Settings::get('BottomLineParams', $config->get('default_bottom_params', 'scroll')),
				'scroll'
			),
		);
	}
}
