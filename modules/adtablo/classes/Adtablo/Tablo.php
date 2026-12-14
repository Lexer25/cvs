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

		if (is_resource($this->socket))
		{
			$this->close();
		}

		return $this;
	}

	/**
	 * Вывести бегущую строку.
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
