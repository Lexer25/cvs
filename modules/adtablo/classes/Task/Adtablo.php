<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * AdTablo: задача Minion.
 *
 *   php index.php --task=adtablo --once
 *   php index.php --task=adtablo --tablo=2
 *   php index.php --task=adtablo --dry-run
 *
 * @package    adtablo
 * @category   Task
 */
class Task_Adtablo extends Minion_Task
{
	protected $_options = array(
		'once'    => FALSE,
		'tablo'   => NULL,
		'dry-run' => FALSE,
	);

	protected function _execute(array $params)
	{
		if ($this->flag($params, 'dry-run'))
		{
			Kohana::$config->load('adtablo')->set('dry_run', TRUE);
		}

		$tablo = empty($params['tablo']) ? NULL : (int) $params['tablo'];
		$once  = $this->flag($params, 'once');

		$dispatcher = new Adtablo_Dispatcher($tablo);
		$code = $dispatcher->run($once);

		if ($once)
		{
			echo json_encode($dispatcher->last_result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n";
		}

		return $code;
	}

	/**
	 * Флаг Minion: --once (без значения) или --once=1.
	 *
	 * @param  array  $params
	 * @param  string $key
	 * @return boolean
	 */
	protected function flag(array $params, $key)
	{
		if ( ! array_key_exists($key, $params))
			return FALSE;

		$value = $params[$key];

		if ($value === NULL)
			return TRUE;

		return ! in_array(strtolower((string) $value), array('', '0', 'false', 'no'), TRUE);
	}
}
