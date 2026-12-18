<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Настройки модуля AdTablo.
 *
 * Параметры Duration, DefaultTablo, Enabled, DryRun, CheckInterval,
 * TabloBusyTtl, TopLineParams, BottomLineParams хранятся в таблице AD_SETTING
 * и редактируются на странице "Настройки". Значения из этого файла
 * используются как значения по умолчанию и как инфраструктурные параметры
 * (адресация, протокол).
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
	// Оставлено для совместимости: show() без указания строки выводит нижнюю.
	'tab_position'        => "\x08\x00\x02\x01",

	// Объявление состоит из двух строк. У каждой строки свой режим вывода
	// (параметр PARAMS_TOP / PARAMS_BOTTOM):
	//   fixed  - фиксированная надпись, команда text;
	//   scroll - бегущая строка, команда scrolText.
	// Первый байт координаты задаёт строку: 0x00 - верхняя, 0x08 - нижняя.
	// Для бегущей строки в конец координаты добавляется 0x01.
	'line_modes' => array(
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
	),

	// Базовые координаты строк (без завершающего 0x01 для бегущей строки).
	'line_positions' => array(
		'top'    => "\x00\x00\x02",
		'bottom' => "\x08\x00\x02",
	),

	// Режимы строк по умолчанию для новых объявлений (могут быть изменены
	// в AD_SETTING: TopLineParams / BottomLineParams).
	'default_top_params'    => 'fixed',
	'default_bottom_params' => 'scroll',

	// Максимальная длина текста в кодировке БД, байт (пакет МПТ <= 255 байт).
	'max_text_length'     => 240,

	// Разрешить одиночный тик диспетчера по HTTP (adtablo/tick) с localhost.
	'allow_web_tick'      => TRUE,

	// Версия модуля.
	'version'             => '1.1',
);
