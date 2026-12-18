<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Кодировки и подстановки в рекламных текстах.
 *
 * База данных СКУД работает в WIN1251 (CHARACTER SET NONE), интерфейс - UTF-8.
 * На табло текст передаётся байтами WIN1251.
 *
 * Подстановки: %date - текущая дата, %time (и $time) - текущее время.
 * Параметры строки (PARAMS_TOP / PARAMS_BOTTOM) начинаются с режима вывода:
 * "fixed" - фиксированная надпись, "scroll" - бегущая строка. Остаток строки
 * параметров (например "{color:#ffffff}") ставится перед текстом.
 *
 * @package    adtablo
 * @category   Text
 */
class Adtablo_Text
{
	/**
	 * Режимы вывода строки (PARAMS_TOP / PARAMS_BOTTOM).
	 *
	 * @return array
	 */
	public static function modes()
	{
		$modes = Kohana::$config->load('adtablo')->get('line_modes');

		if ( ! is_array($modes) OR empty($modes))
		{
			$modes = array(
				'fixed' => array(
					'label'     => 'Фиксированная надпись',
					'command'   => 'text',
					'scrolling' => FALSE,
				),
				'scroll' => array(
					'label'     => 'Бегущая строка',
					'command'   => 'scrolText',
					'scrolling' => TRUE,
				),
			);
		}

		return $modes;
	}

	/**
	 * Названия режимов для интерфейса: режим => подпись.
	 *
	 * @return array
	 */
	public static function mode_labels()
	{
		$result = array();

		foreach (Adtablo_Text::modes() as $mode => $definition)
		{
			$result[$mode] = isset($definition['label']) ? $definition['label'] : $mode;
		}

		return $result;
	}

	/**
	 * Приведение значения параметра к каноническому режиму.
	 *
	 * Допустимы "fixed"/"scroll" и алиасы команд протокола ("text"/"scrolText").
	 *
	 * @param  string $value
	 * @param  string $default
	 * @return string
	 */
	public static function normalize_mode($value, $default = 'fixed')
	{
		$value = strtolower(trim((string) $value));

		$aliases = array(
			'fixed'       => 'fixed',
			'fix'         => 'fixed',
			'text'        => 'fixed',
			'stext'       => 'fixed',
			'fixedtext'   => 'fixed',
			'scroll'      => 'scroll',
			'scrolling'   => 'scroll',
			'scrol'       => 'scroll',
			'scroltext'   => 'scroll',
			'scrolltext'  => 'scroll',
			'running'     => 'scroll',
		);

		if (isset($aliases[$value]))
			return $aliases[$value];

		$modes = Adtablo_Text::modes();

		if (isset($modes[$value]))
			return $value;

		return $default;
	}

	/**
	 * Проверка допустимости режима (без подстановки значения по умолчанию).
	 *
	 * @param  string $value
	 * @return boolean
	 */
	public static function is_mode($value)
	{
		$value = strtolower(trim((string) $value));

		if ($value === '')
			return FALSE;

		return (Adtablo_Text::normalize_mode($value, NULL) !== NULL);
	}

	/**
	 * Разобрать PARAMS строки: режим вывода + параметры оформления.
	 *
	 * Если первый токен не является режимом, он считается параметром
	 * оформления (совместимость со старым форматом "{color:#ffffff}").
	 *
	 * @param  string $params
	 * @param  string $default_mode
	 * @return array  array('mode', 'format')
	 */
	public static function parse_params($params, $default_mode = 'fixed')
	{
		$params = trim((string) $params);
		$default_mode = Adtablo_Text::normalize_mode($default_mode, 'fixed');

		if ($params === '')
		{
			return array('mode' => $default_mode, 'format' => '');
		}

		$length = strcspn($params, " \t\r\n");
		$first  = substr($params, 0, $length);
		$rest   = trim(substr($params, $length));

		if (Adtablo_Text::is_mode($first))
		{
			return array(
				'mode'   => Adtablo_Text::normalize_mode($first, $default_mode),
				'format' => $rest,
			);
		}

		return array('mode' => $default_mode, 'format' => $params);
	}

	/**
	 * Режим строки из PARAMS.
	 *
	 * @param  string $params
	 * @param  string $default_mode
	 * @return string
	 */
	public static function mode($params, $default_mode = 'fixed')
	{
		$parsed = Adtablo_Text::parse_params($params, $default_mode);

		return $parsed['mode'];
	}

	/**
	 * Параметры оформления строки (без режима).
	 *
	 * @param  string $params
	 * @return string
	 */
	public static function params_format($params)
	{
		$parsed = Adtablo_Text::parse_params($params, 'fixed');

		return $parsed['format'];
	}

	/**
	 * Собрать PARAMS из режима и параметров оформления.
	 *
	 * @param  string $mode
	 * @param  string $format
	 * @return string
	 */
	public static function build_params($mode, $format = '')
	{
		$mode   = Adtablo_Text::normalize_mode($mode, 'fixed');
		$format = trim((string) $format);

		return ($format === '') ? $mode : $mode.' '.$format;
	}

	/**
	 * UTF-8 -> кодировка БД.
	 *
	 * @param  string $text
	 * @return string
	 */
	public static function to_db($text)
	{
		if ($text === NULL OR $text === '')
			return (string) $text;

		$result = @iconv('UTF-8', 'windows-1251//TRANSLIT', $text);

		if ($result === FALSE)
		{
			$result = mb_convert_encoding($text, 'windows-1251', 'UTF-8');
		}

		return $result;
	}

	/**
	 * Кодировка БД -> UTF-8.
	 *
	 * @param  string $text
	 * @return string
	 */
	public static function from_db($text)
	{
		if ($text === NULL OR $text === '')
			return (string) $text;

		$result = @iconv('windows-1251', 'UTF-8', $text);

		if ($result === FALSE)
		{
			$result = mb_convert_encoding($text, 'UTF-8', 'windows-1251');
		}

		return $result;
	}

	/**
	 * Длина текста в байтах кодировки БД.
	 *
	 * @param  string $text UTF-8
	 * @return integer
	 */
	public static function length($text)
	{
		return strlen(Adtablo_Text::to_db($text));
	}

	/**
	 * Подставить дату/время и параметры оформления (режим не выводится).
	 *
	 * @param  string   $text   текст (UTF-8)
	 * @param  string   $params параметры текста, например "{color:#ffffff}"
	 * @param  integer  $now    метка времени
	 * @return string
	 */
	public static function render($text, $params = '', $now = NULL)
	{
		if ($now === NULL)
			$now = time();

		$replace = array(
			'%date' => date('d.m.Y', $now),
			'%time' => date('H:i', $now),
			'$time' => date('H:i', $now),
		);

		$result = str_replace(array_keys($replace), array_values($replace), (string) $text);

		$params = Adtablo_Text::params_format($params);

		if ($params !== '')
		{
			// Параметры оформления (цвет) передаются перед текстом.
			$result = $params.$result;
		}

		return $result;
	}

	/**
	 * Текст для табло в байтах WIN1251.
	 *
	 * @param  array    $message строка AD_MESSAGES (TEXT/PARAMS в UTF-8)
	 * @param  integer  $now
	 * @return string
	 */
	public static function for_tablo(array $message, $now = NULL)
	{
		$text = Adtablo_Text::render(
			Arr::get($message, 'BOTTOM_TEXT', Arr::get($message, 'TEXT', '')),
			Arr::get($message, 'BOTTOM_PARAMS', Arr::get($message, 'PARAMS', '')),
			$now
		);

		return Adtablo_Text::to_db($text);
	}

	/**
	 * Подготовить две строки объявления для табло.
	 *
	 * @param  array   $message строка AD_MESSAGES (поля TOP_ и BOTTOM_ в UTF-8)
	 * @param  integer $now
	 * @param  integer $max     максимальная длина строки в байтах БД (0 - без ограничения)
	 * @return array   top/bottom => array('mode', 'text' в байтах БД, 'display' в UTF-8)
	 */
	public static function tablo_lines(array $message, $now = NULL, $max = 0)
	{
		$result = array();

		foreach (array('top' => 'TOP', 'bottom' => 'BOTTOM') as $line => $prefix)
		{
			$text   = Arr::get($message, $prefix.'_TEXT', '');
			$params = Arr::get($message, $prefix.'_PARAMS', '');
			$mode   = Arr::get($message, $prefix.'_MODE', ($line === 'top') ? 'fixed' : 'scroll');

			$mode     = Adtablo_Text::mode($params, $mode);
			$rendered = Adtablo_Text::render($text, $params, $now);
			$raw      = Adtablo_Text::to_db($rendered);

			$max = (int) $max;

			if ($max > 0 AND strlen($raw) > $max)
			{
				$raw      = substr($raw, 0, $max);
				$rendered = Adtablo_Text::from_db($raw);
			}

			$result[$line] = array(
				'mode'    => $mode,
				'text'    => $raw,
				'display' => $rendered,
			);
		}

		return $result;
	}

	/**
	 * Человекочитаемая подпись двух строк (для журнала, панели, списков).
	 *
	 * @param  string $top
	 * @param  string $bottom
	 * @return string
	 */
	public static function lines_text($top, $bottom)
	{
		$parts = array();

		if ((string) $top !== '')
			$parts[] = (string) $top;

		if ((string) $bottom !== '')
			$parts[] = (string) $bottom;

		return implode(' / ', $parts);
	}

	/**
	 * Человекочитаемая длительность.
	 *
	 * @param  integer $seconds
	 * @return string
	 */
	public static function duration($seconds)
	{
		$seconds = (int) $seconds;

		if ($seconds < 60)
			return $seconds.' с';

		$minutes = floor($seconds / 60);
		$rest    = $seconds % 60;

		if ($minutes < 60)
			return $rest ? $minutes.' мин '.$rest.' с' : $minutes.' мин';

		$hours = floor($minutes / 60);
		$minutes = $minutes % 60;

		return $minutes ? $hours.' ч '.$minutes.' мин' : $hours.' ч';
	}
}
