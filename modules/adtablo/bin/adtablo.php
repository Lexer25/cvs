<?php

/**
 * AdTablo: запуск диспетчера рекламы из командной строки.
 *
 * Примеры:
 *   php adtablo.php                 - цикл опроса (1 раз в секунду)
 *   php adtablo.php --once          - один тик и выход (для планировщика)
 *   php adtablo.php --tablo=2       - только табло #2
 *   php adtablo.php --dry-run       - не отправлять команды на табло
 *
 * Скрипт использует bootstrap приложения, поэтому все настройки БД и модулей
 * берутся из application/bootstrap.php.
 */

define('EXT', '.php');

$root = dirname(dirname(dirname(__DIR__)));

define('DOCROOT', $root.DIRECTORY_SEPARATOR);
define('APPPATH', $root.DIRECTORY_SEPARATOR.'application'.DIRECTORY_SEPARATOR);
define('MODPATH', $root.DIRECTORY_SEPARATOR.'modules'.DIRECTORY_SEPARATOR);
define('SYSPATH', $root.DIRECTORY_SEPARATOR.'system'.DIRECTORY_SEPARATOR);

define('KOHANA_START_TIME', microtime(TRUE));
define('KOHANA_START_MEMORY', memory_get_usage());

if ( ! is_file(APPPATH.'bootstrap'.EXT))
{
	fwrite(STDERR, "Не найден bootstrap приложения: ".APPPATH."bootstrap.php\n");
	exit(1);
}

require APPPATH.'bootstrap'.EXT;

if (PHP_SAPI !== 'cli')
{
	echo "Только для командной строки\n";
	exit(1);
}

$once   = FALSE;
$dry    = FALSE;
$tablo  = NULL;
$help   = FALSE;

foreach (array_slice($argv, 1) as $arg)
{
	if ($arg === '--once')
	{
		$once = TRUE;
	}
	elseif ($arg === '--dry-run')
	{
		$dry = TRUE;
	}
	elseif ($arg === '--help' OR $arg === '-h')
	{
		$help = TRUE;
	}
	elseif (preg_match('/^--tablo=(\d+)$/', $arg, $match))
	{
		$tablo = (int) $match[1];
	}
	else
	{
		fwrite(STDERR, "Неизвестный параметр: ".$arg."\n");
		exit(1);
	}
}

if ($help)
{
	echo "AdTablo. Менеджер рекламы табло.\n\n";
	echo "  php adtablo.php [--once] [--tablo=N] [--dry-run]\n\n";
	echo "  --once       один тик и выход\n";
	echo "  --tablo=N    обрабатывать только табло N (HL_PARAM.ID)\n";
	echo "  --dry-run    не отправлять команды на табло\n";
	exit(0);
}

if ($dry)
{
	Kohana::$config->load('adtablo')->set('dry_run', TRUE);
}

try
{
	$dispatcher = new Adtablo_Dispatcher($tablo);
	$code = $dispatcher->run($once);
}
catch (Exception $e)
{
	fwrite(STDERR, "Ошибка AdTablo: ".$e->getMessage()."\n");
	exit(1);
}

if ($once)
{
	echo json_encode($dispatcher->last_result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n";
}

exit($code);
