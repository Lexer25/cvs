<?php defined('SYSPATH') or die('No direct script access.');

/**
 * Адреса табло и контроллеров ворот.
 *
 * Данные берутся из таблицы HL_PARAM: для каждой строки (ворота) выводятся
 * IP и порт табло, а также IP и порт контроллера ворот.
 *
 * @package    CVS
 * @category   Gates
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru
 */
class GateInfo {

	// группа конфигурации базы данных по умолчанию
	const DEFAULT_GROUP = 'fb';

	/**
	 * Получить адреса табло и ворот для всех строк HL_PARAM.
	 *
	 * @param   string  $group  имя группы конфигурации database
	 * @return  array   ok, error, rows
	 */
	public static function get($group = NULL)
	{
		if ($group === NULL)
		{
			$group = self::DEFAULT_GROUP;
		}

		$result = array(
			'ok'    => FALSE,
			'error' => '',
			'rows'  => array(),
		);

		$sql = 'select hlp.id,
						hlp.name,
						hlp.tablo_ip,
						hlp.tablo_port,
						hlp.box_ip,
						hlp.box_port,
						hlp.is_enter
				from hl_param hlp
				order by hlp.id';

		try
		{
			$query = DB::query(Database::SELECT, $sql)
				->execute(Database::instance($group))
				->as_array();

			foreach ($query as $row)
			{
				$result['rows'][] = array(
					'id'         => (string) Arr::get($row, 'ID', ''),
					'name'       => self::_utf8((string) Arr::get($row, 'NAME', '')),
					'tablo_ip'   => trim((string) Arr::get($row, 'TABLO_IP', '')),
					'tablo_port' => trim((string) Arr::get($row, 'TABLO_PORT', '')),
					'box_ip'     => trim((string) Arr::get($row, 'BOX_IP', '')),
					'box_port'   => trim((string) Arr::get($row, 'BOX_PORT', '')),
					'is_enter'   => (string) Arr::get($row, 'IS_ENTER', ''),
				);
			}

			$result['ok'] = TRUE;
		}
		catch (Exception $e)
		{
			$result['error'] = self::_utf8($e->getMessage());
		}

		return $result;
	}

	/**
	 * Привести текст из базы (windows-1251) к UTF-8.
	 *
	 * @param   string  $text
	 * @return  string
	 */
	protected static function _utf8($text)
	{
		$text = (string) $text;

		if ($text === '' OR preg_match('//u', $text))
		{
			return $text;
		}

		$converted = @iconv('CP1251', 'UTF-8//IGNORE', $text);

		if ($converted === FALSE OR $converted === '')
		{
			$converted = @mb_convert_encoding($text, 'UTF-8', 'Windows-1251');
		}

		return ($converted === FALSE OR $converted === '') ? $text : $converted;
	}

} // End GateInfo
