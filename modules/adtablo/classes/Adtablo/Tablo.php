<?php defined('SYSPATH') OR die('No direct script access.');

/**
 * Табло: адресация через HL_PARAM и безопасная отправка команд.
 *
 * Наследник phpTablo (модуль ver30) с проверкой результата подключения.
 * В отличие от CVS менеджер рекламы НЕ выставляет мьютекс табло: мьютекс -
 * это признак занятости табло сообщением CVS.
 *
 * @package    adtablo
 * @category   Tablo
 */
class Adtablo_Tablo extends phpTablo
{
	/**
	 * Список табло из HL_PARAM для выпадающих списков.
	 *
	 * @return array
	 */
	public static function available()
	{
		$rows = Adtablo_Db::rows(
			'SELECT ID, NAME, TABLO_IP, TABLO_PORT FROM HL_PARAM'
			.' WHERE TABLO_IP IS NOT NULL AND TABLO_IP <> \'\''
			.' ORDER BY ID'
		);

		$result = array();

		foreach ($rows as $row)
		{
			$result[] = array(
				'ID'         => (int) $row['ID'],
				'NAME'       => Adtablo_Text::from_db($row['NAME']),
				'IP'         => trim((string) $row['TABLO_IP']),
				'PORT'       => (int) $row['TABLO_PORT'],
			);
		}

		return $result;
	}

	/**
	 * Одно табло.
	 *
	 * @param  integer $id
	 * @return array|NULL
	 */
	public static function find($id)
	{
		$row = Adtablo_Db::row(
			'SELECT ID, NAME, TABLO_IP, TABLO_PORT FROM HL_PARAM WHERE ID = ?',
			array((int) $id)
		);

		if ($row === NULL)
			return NULL;

		return array(
			'ID'   => (int) $row['ID'],
			'NAME' => Adtablo_Text::from_db($row['NAME']),
			'IP'   => trim((string) $row['TABLO_IP']),
			'PORT' => (int) $row['TABLO_PORT'],
		);
	}

	/**
	 * Безопасное выполнение команды: неподключённое табло не считается
	 * успешно отработавшим.
	 *
	 * @return Adtablo_Tablo
	 */
	public function execute()
	{
		// История команд для эмулятора (как в phpTablo).
		Cache::instance()->set('tablo_'.$this->address, Debug::vars($this), 3600);

		if ( ! $this->isEnabled)
		{
			$this->result = 'Err';
			$this->edesc  = 'Табло не задано (пустой адрес)';
			return $this;
		}

		if ( ! $this->beginWriter())
			return $this;

		if ( ! $this->connect())
		{
			if (is_resource($this->socket))
			{
				@socket_close($this->socket);
			}

			return $this;
		}

		$packet = $this->make_binary_command($this->command);
		$answer = $this->sendCommand($packet);

		$this->checkAnswer($answer);
		$this->record_display();

		if (is_resource($this->socket))
		{
			$this->close();
		}

		return $this;
	}

	/**
	 * Реклама и ручной вывод уступают сообщению CVS, даже если мьютекс был
	 * выставлен, пока команда ждала блокировку writer'а.
	 *
	 * @param  integer $id_tablo
	 * @return boolean
	 */
	protected function writer_must_defer($id_tablo)
	{
		if (empty($this->displayContext['source'])
			OR ! in_array($this->displayContext['source'], array('adtablo', 'manual'), TRUE))
		{
			return FALSE;
		}

		if ( ! class_exists('Adtablo_Mutex'))
			return FALSE;

		try
		{
			return Adtablo_Mutex::busy($id_tablo);
		}
		catch (Exception $e)
		{
			$this->log_display_error('проверка мьютекса табло #'.$id_tablo.': '.$e->getMessage());
			return FALSE;
		}
	}

	/**
	 * Вывести строку табло.
	 *
	 * Объявление состоит из двух строк: top (верхняя) и bottom (нижняя).
	 * Режим fixed - фиксированная надпись (команда text), scroll - бегущая
	 * строка (команда scrolText). Координата строки берётся из секции
	 * line_positions конфига; для бегущей строки добавляется байт 0x01.
	 *
	 * @param  string $line 'top' или 'bottom'
	 * @param  string $mode 'fixed' или 'scroll'
	 * @param  string $text байты WIN1251
	 * @return Adtablo_Tablo
	 */
	public function show_line($line, $mode, $text)
	{
		$line = ($line === 'top') ? 'top' : 'bottom';
		$mode = Adtablo_Text::normalize_mode($mode, 'fixed');

		$config    = Kohana::$config->load('adtablo');
		$positions = $config->get('line_positions', array('top' => "\x00\x00\x02", 'bottom' => "\x08\x00\x02"));
		$modes     = Adtablo_Text::modes();

		$base       = isset($positions[$line]) ? $positions[$line] : $positions['top'];
		$definition = isset($modes[$mode]) ? $modes[$mode] : $modes['fixed'];

		$this->command      = $definition['command'];
		$this->coordinate   = $base.( ! empty($definition['scrolling']) ? "\x01" : '');
		$this->commandParam = $text;

		return $this->execute();
	}

	/**
	 * Очистить одну строку табло (пустая фиксированная надпись).
	 *
	 * @param  string $line 'top' или 'bottom'
	 * @return Adtablo_Tablo
	 */
	public function clear_line($line)
	{
		return $this->show_line($line, 'fixed', '');
	}

	/**
	 * Вывести обе строки объявления.
	 *
	 * @param  array $lines array('top' => array('mode', 'text'), 'bottom' => ...)
	 *                      text - байты WIN1251; пустой текст очищает строку
	 * @return Adtablo_Tablo
	 */
	public function show_lines(array $lines)
	{
		// Если в состоянии есть строки на другом экране (например, после
		// сообщения CVS на экране 3, 4 или 6), без clearTablo они останутся
		// на устройстве вместе с новым объявлением на экране 2.
		if ($this->needs_clear_before_show($lines))
		{
			$this->clear_screen();

			if ( ! $this->ok())
				return $this;
		}

		foreach (array('top', 'bottom') as $line)
		{
			if ( ! array_key_exists($line, $lines))
				continue;

			$text = (string) Arr::get($lines[$line], 'text', '');

			if ($text === '')
			{
				$this->clear_line($line);
			}
			else
			{
				$this->show_line($line, Arr::get($lines[$line], 'mode', 'fixed'), $text);
			}

			if ( ! $this->ok())
				return $this;
		}

		return $this;
	}

	/**
	 * Нужно ли очистить табло перед выводом нового объявления.
	 *
	 * Очистка нужна, если прежние строки находятся на экране/в положении,
	 * которое новым выводом не перезапишется, либо состояние ещё неизвестно.
	 *
	 * @param  array $lines
	 * @return boolean
	 */
	protected function needs_clear_before_show(array $lines)
	{
		if (empty($this->displayContext['id_tablo']) OR ! class_exists('Tablo_Display'))
			return FALSE;

		$id_tablo = (int) $this->displayContext['id_tablo'];

		try
		{
			$state = Tablo_Display::get($id_tablo);
		}
		catch (Exception $e)
		{
			$this->log_display_error('чтение состояния табло #'.$id_tablo.': '.$e->getMessage());
			return FALSE;
		}

		// После установки/потери кэша неизвестно, что осталось на устройстве.
		if (empty($state['known']))
			return TRUE;

		$config    = Kohana::$config->load('adtablo');
		$positions = $config->get('line_positions', array(
			'top'    => "\x00\x00\x02",
			'bottom' => "\x08\x00\x02",
		));
		$targets = array();

		foreach (array('top', 'bottom') as $line)
		{
			if ( ! array_key_exists($line, $lines))
				continue;

			$base = isset($positions[$line]) ? $positions[$line] : $positions['top'];
			$screen = (strlen($base) >= 3) ? ord($base[2]) : 0;

			$targets[$screen.':'.$line] = TRUE;
		}

		foreach ($state['lines'] as $old)
		{
			$key = (int) $old['screen'].':'.$old['position'];

			if ( ! isset($targets[$key]))
				return TRUE;
		}

		return FALSE;
	}

	/**
	 * Вывести бегущую строку в нижнюю строку (совместимость со старым кодом).
	 *
	 * @param  string $text байты WIN1251
	 * @return Adtablo_Tablo
	 */
	public function show($text)
	{
		$this->command      = 'scrolText';
		$this->commandParam = $text;
		$this->coordinate   = Kohana::$config->load('adtablo')->get('tab_position', "\x08\x00\x02\x01");

		return $this->execute();
	}

	/**
	 * Очистить табло.
	 *
	 * @return Adtablo_Tablo
	 */
	public function clear_screen()
	{
		$this->command      = 'clearTablo';
		$this->commandParam = '';
		$this->coordinate   = '';

		return $this->execute();
	}

	/**
	 * Успешно ли выполнена команда.
	 *
	 * @return boolean
	 */
	public function ok()
	{
		return ($this->result === 'OK');
	}

	/**
	 * Описание ошибки.
	 *
	 * @return string
	 */
	public function error_text()
	{
		if ($this->result === 'OK')
			return 'OK';

		return $this->edesc ? $this->edesc : 'неизвестная ошибка';
	}
}
