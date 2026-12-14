<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Кодировки и подстановки в рекламных текстах.
 *
 * База данных СКУД работает в WIN1251 (CHARACTER SET NONE), интерфейс - UTF-8.
 * На табло текст передаётся байтами WIN1251.
 *
 * Подстановки: %date - текущая дата, %time (и $time) - текущее время.
 * Параметры текста (например "{color:#ffffff}") ставятся перед текстом.
 *
 * @package    adtablo
 * @category   Text
 */
class Adtablo_Text
{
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
	 * Подставить дату/время и параметры.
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
			'%time' => date('H:i:s', $now),
			'$time' => date('H:i:s', $now),
		);

		$result = str_replace(array_keys($replace), array_values($replace), (string) $text);

		$params = trim((string) $params);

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
	 * @param  array    $message строка AD_MESSAGES (MESS/PARAMS в UTF-8)
	 * @param  integer  $now
	 * @return string
	 */
	public static function for_tablo(array $message, $now = NULL)
	{
		$text = Adtablo_Text::render(
			Arr::get($message, 'TEXT', ''),
			Arr::get($message, 'PARAMS', ''),
			$now
		);

		return Adtablo_Text::to_db($text);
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
