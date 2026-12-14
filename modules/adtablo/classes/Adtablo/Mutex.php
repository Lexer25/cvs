<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Мьютекс табло (общий ресурс CVS и менеджера рекламы).
 *
 * CVS перед выводом своего сообщения выставляет мьютекс
 * "<prefix>_<id_tablo>" со сроком жизни 40 секунд (см. phpTablo::setMutex()).
 * Менеджер рекламы проверяет мьютекс перед каждым выводом: пока он есть,
 * реклама не выводится, а после исчезновения последний текст показывается
 * повторно.
 *
 * @package    adtablo
 * @category   Mutex
 */
class Adtablo_Mutex
{
	/**
	 * Имя мьютекса табло.
	 *
	 * @param  integer $id_tablo
	 * @return string
	 */
	public static function name($id_tablo = 0)
	{
		$prefix = Kohana::$config->load('adtablo')->get('mutex_prefix', 'tabloBusy');

		if ($id_tablo)
			return $prefix.'_'.(int) $id_tablo;

		return $prefix;
	}

	/**
	 * Занято ли табло событием CVS.
	 *
	 * Проверяется мьютекс конкретного табло и общий (совместимость с ТЗ,
	 * где используется единое имя tabloBusy).
	 *
	 * @param  integer $id_tablo
	 * @return boolean
	 */
	public static function busy($id_tablo = 0)
	{
		if (Cache::instance()->get(Adtablo_Mutex::name($id_tablo)))
			return TRUE;

		if ($id_tablo AND Cache::instance()->get(Adtablo_Mutex::name(0)))
			return TRUE;

		return FALSE;
	}

	/**
	 * Выставить мьютекс.
	 *
	 * @param  integer $id_tablo
	 * @param  integer $ttl      секунды
	 * @param  array   $data
	 * @return void
	 */
	public static function set($id_tablo, $ttl = NULL, array $data = array())
	{
		if ($ttl === NULL)
		{
			$ttl = (int) Adtablo_Settings::get('TabloBusyTtl', 40);
		}

		$ttl = max(1, (int) $ttl);

		Cache::instance()->set(
			Adtablo_Mutex::name($id_tablo),
			serialize(array(
				'name' => Adtablo_Mutex::name($id_tablo),
				'time' => date('Y-m-d H:i:s'),
				'ttl'  => $ttl,
				'data' => $data,
			)),
			$ttl
		);
	}

	/**
	 * Снять мьютекс.
	 *
	 * @param  integer $id_tablo
	 * @return boolean
	 */
	public static function clear($id_tablo)
	{
		return Cache::instance()->delete(Adtablo_Mutex::name($id_tablo));
	}

	/**
	 * Состояние мьютекса для интерфейса.
	 *
	 * @param  integer $id_tablo
	 * @return array
	 */
	public static function info($id_tablo)
	{
		$value = Cache::instance()->get(Adtablo_Mutex::name($id_tablo));

		return array(
			'name' => Adtablo_Mutex::name($id_tablo),
			'busy' => (bool) $value,
			'data' => $value ? @unserialize($value) : NULL,
		);
	}
}
