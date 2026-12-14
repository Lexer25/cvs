<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Настройки модуля AdTablo.
 *
 * Параметры Duration, DefaultTablo, Enabled, DryRun, CheckInterval,
 * TabloBusyTtl хранятся в таблице AD_SETTING и редактируются на странице
 * "Настройки". Значения из этого файла используются как значения по
 * умолчанию и как инфраструктурные параметры (адресация, протокол).
 *
 * @package    adtablo
 * @category   Config
 */
return array(

	// Группа подключения из modules/ver30/config/database.php.
	// 'fb' => ODBC DSN HL (Firebird/InterBase СКУД Артонит Сити).
	'database'            => 'fb',

	// Имя мьютекса табло. CVS выставляет '<mutex_prefix>_<id_tablo>' на время
	// показа своего сообщения, менеджер рекламы в это время рекламу не выводит.
	'mutex_prefix'        => 'tabloBusy',

	// Время жизни мьютекса по умолчанию, сек. (CVS: 40 сек по ТЗ).
	'mutex_ttl'           => 40,

	// Период опроса расписания, сек.
	'check_interval'      => 1,

	// Табло по умолчанию (HL_PARAM.ID), если в задаче не указано.
	'default_tablo'       => 2,

	// Тестовый режим: команды на табло не отправляются, только журнал.
	'dry_run'             => FALSE,

	// Координаты вывода бегущей строки (протокол МПТ, как в CVS):
	// 0x08 - нижняя строка, далее тип/скорость/направление.
	'tab_position'        => "\x08\x00\x02\x01",

	// Максимальная длина текста в кодировке БД, байт (пакет МПТ <= 255 байт).
	'max_text_length'     => 240,

	// Разрешить одиночный тик диспетчера по HTTP (adtablo/tick) с localhost.
	'allow_web_tick'      => TRUE,

	// Версия модуля.
	'version'             => '1.0',
);
