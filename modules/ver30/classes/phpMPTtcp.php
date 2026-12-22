<?php

/*
	phpMPTtcp
	реализация протокола обмена с контроллером MPT по TCP/UDP

	Формат кадра запроса: [LEN][CMD][PARAM...][BCC]
	Формат кадра ответа:  [LEN][...][CMD][RESULT][DATA...][BCC]
	LEN - полная длина кадра, включая LEN и BCC; BCC - XOR всех байт кроме последнего.
	 ver 2.0 22.12.2026
*/

class phpMPTtcp
{
	const RESULT_OK = 'OK';
	const RESULT_ERROR = 'err';

	protected $socket = NULL;            /* holds the socket */
	public $address;            /* broker address */
	public $port;                /* broker port */
	private $connection = FALSE;            /* stores connection */
	private $remote_port = NULL;            /* фактически использованный порт */
	public $result;            /* результат выполнения команды */
	public $answer;            /* ответ на команду (если он должен быть) */
	public $command;            /* команда для выполнения */
	public $commandParam;            /* параметры команды */
	public $coordinate;            /* координаты вывода строки на табло */
	public $binCommand;            /* команда для выполнения */
	public $codeCommand;            /* код команды контроллера */
	public $udp_delay = 500000;            /* сколько ждать ответа UDP, микросекунд */
	public $protocol = 1;            /* 0 - UDP, 1 - TCP */
	public $edesc;            /* Описание возникшей ошибки. Заполняется если result == err */

	/* Таймауты, секунды. Таймаут чтения/записи действует на всю операцию, а не на отдельный вызов. */
	public $connect_timeout = 5;
	public $write_timeout = 3;
	public $read_timeout = 3;

	/*
	 * В базе данных исторически хранится UDP-порт 1985. Контроллер по TCP слушает
	 * 8000, поэтому при protocol = 1 переданный в конструктор порт 1985
	 * заменяется на tcp_port. Любой другой корректный порт используется как есть.
	 */
	public $tcp_port = 8000;
	public $udp_port = 1985;

	public function __construct($address, $port)
	{
		$this->address = $address;
		$this->port = $port;
	}

	public function __destruct()
	{
		$this->disconnect();
	}

	/*
	 * Оставлено для совместимости с прежним API. Внутри connect() подключение
	 * всегда выполняется неблокирующим сокетом с ожиданием через socket_select()
	 * и проверкой SO_ERROR, поэтому отдельный алгоритм здесь не нужен.
	 */
	public function connect_unblock()
	{
		return $this->connect();
	}

	public function connect()
	{
		$this->disconnect();
		$this->result = NULL;
		$this->edesc = '';
		$this->answer = '';

		$protocol = (int) $this->protocol;
		if ($protocol !== 0 && $protocol !== 1)
		{
			$this->_fail('Неподдерживаемый протокол: '.$this->protocol);
			return FALSE;
		}

		if ( ! is_string($this->address) OR $this->address === '')
		{
			$this->_fail('Не задан адрес контроллера');
			return FALSE;
		}

		$port = $this->_effectivePort($protocol);
		if ($port < 1 OR $port > 65535)
		{
			$this->_fail('Некорректный порт контроллера: '.$port);
			return FALSE;
		}

		if ($protocol === 0)
		{
			$type = SOCK_DGRAM;
			$ip_protocol = SOL_UDP;
		}
		else
		{
			$type = SOCK_STREAM;
			$ip_protocol = SOL_TCP;
		}

		$socket = @socket_create(AF_INET, $type, $ip_protocol);
		if ($socket === FALSE)
		{
			$error = socket_last_error();
			$this->_fail('Не удалось создать сокет: '.socket_strerror($error).' ('.$error.')');
			return FALSE;
		}

		$this->socket = $socket;
		$this->connection = FALSE;
		$this->remote_port = $port;

		if ( ! @socket_set_nonblock($socket))
		{
			$error = socket_last_error($socket);
			$this->_fail('Не удалось перевести сокет в неблокирующий режим: '.socket_strerror($error).' ('.$error.')');
			$this->disconnect();
			return FALSE;
		}

		$connected = @socket_connect($socket, $this->address, $port);
		if ($connected === FALSE)
		{
			$error = socket_last_error($socket);
			if ( ! $this->_isConnectInProgress($error))
			{
				$this->_fail('Не удалось подключиться к '.$this->address.':'.$port.': '.socket_strerror($error).' ('.$error.')');
				$this->disconnect();
				return FALSE;
			}

			socket_clear_error($socket);
			/* В Windows отказ неблокирующего connect приходит в except-наборе,
			 * в POSIX - в write-наборе. Ожидаем оба, результат проверяем по SO_ERROR. */
			$ready = $this->_waitIO(FALSE, TRUE, $this->connect_timeout, TRUE);
			if ($ready === -1)
			{
				$this->disconnect();
				return FALSE;
			}
			if ($ready === 0)
			{
				$this->_fail('Таймаут подключения к '.$this->address.':'.$port.' ('.$this->connect_timeout.' с)');
				$this->disconnect();
				return FALSE;
			}

			$error = @socket_get_option($socket, SOL_SOCKET, SO_ERROR);
			if ($error === FALSE)
			{
				$code = socket_last_error($socket);
				$this->_fail('Не удалось проверить результат подключения к '.$this->address.':'.$port.': '.socket_strerror($code).' ('.$code.')');
				$this->disconnect();
				return FALSE;
			}
			if ((int) $error !== 0)
			{
				$this->_fail('Не удалось подключиться к '.$this->address.':'.$port.': '.socket_strerror((int) $error).' ('.$error.')');
				$this->disconnect();
				return FALSE;
			}
		}

		socket_clear_error($socket);
		$this->connection = TRUE;

		return TRUE;
	}

	/*
	 * Закрывает сокет и сбрасывает состояние соединения.
	 */
	public function close()
	{
		$this->disconnect();
	}

	public function disconnect()
	{
		if (is_resource($this->socket))
		{
			@socket_close($this->socket);
		}

		$this->socket = NULL;
		$this->connection = FALSE;
		$this->remote_port = NULL;
	}

	/*
	 * Отправляет один кадр и возвращает один ответ.
	 * При ошибке выставляет result = 'err', заполняет edesc и возвращает ''.
	 */
	public function sendCommand($command)
	{
		if ($this->connection !== TRUE OR ! is_resource($this->socket))
		{
			if ($this->result !== self::RESULT_ERROR)
			{
				$this->_fail('Нет установленного соединения с '.$this->address.':'.$this->_effectivePort((int) $this->protocol));
			}
			return '';
		}

		if ( ! is_string($command) OR $command === '')
		{
			$this->_fail('Пустая команда для отправки');
			return '';
		}

		if ( ! $this->_writeAll($command))
		{
			return '';
		}

		if ((int) $this->protocol === 0)
		{
			return $this->_readUdpReply();
		}

		return $this->_readTcpFrame();
	}

	/*
	 * Отправляет все байты. Для TCP учитывает частичную запись; для UDP
	 * дейтаграмма должна быть отправлена целиком одним вызовом.
	 */
	private function _writeAll($data)
	{
		$total = strlen($data);
		$offset = 0;
		$is_udp = ((int) $this->protocol === 0);
		$deadline = microtime(TRUE) + max(0, (float) $this->write_timeout);

		while ($offset < $total)
		{
			$chunk = $is_udp ? $data : substr($data, $offset);
			$written = @socket_write($this->socket, $chunk, strlen($chunk));

			if ($written === FALSE)
			{
				$error = socket_last_error($this->socket);
				if ($this->_isWouldBlock($error) OR $this->_isInterrupted($error))
				{
					socket_clear_error($this->socket);
					$left = $deadline - microtime(TRUE);
					if ($left <= 0)
					{
						$this->_fail('Таймаут отправки команды на '.$this->_endpoint());
						return FALSE;
					}

					$ready = $this->_waitIO(FALSE, TRUE, $left);
					if ($ready === -1)
					{
						return FALSE;
					}
					if ($ready === 0)
					{
						$this->_fail('Таймаут отправки команды на '.$this->_endpoint());
						return FALSE;
					}
					continue;
				}

				$this->_fail('Ошибка отправки команды на '.$this->_endpoint().': '.socket_strerror($error).' ('.$error.')');
				return FALSE;
			}

			if ($written === 0)
			{
				$this->_fail('Ошибка отправки команды на '.$this->_endpoint().': записано 0 байт');
				return FALSE;
			}

			if ($is_udp)
			{
				if ($written !== $total)
				{
					$this->_fail('UDP: отправлена только часть дейтаграммы ('.$written.' из '.$total.' байт)');
					return FALSE;
				}
				return TRUE;
			}

			$offset += $written;
		}

		return TRUE;
	}

	/*
	 * Читает ровно один TCP-кадр: сначала байт длины, затем недостающие байты.
	 * Общий таймаут ограничивает чтение всего кадра, а не каждого фрагмента.
	 */
	private function _readTcpFrame()
	{
		$deadline = microtime(TRUE) + max(0, (float) $this->read_timeout);

		$first = $this->_readSome(1, $deadline);
		if ($first === FALSE)
		{
			return '';
		}

		$length = ord($first);
		if ($length < 5)
		{
			$this->_fail('Некорректная длина ответа '.$length.' байт: кадр ответа не может быть короче 5 байт');
			return '';
		}

		$frame = $first;
		$left = $length - 1;
		while ($left > 0)
		{
			$chunk = $this->_readSome($left, $deadline);
			if ($chunk === FALSE)
			{
				return '';
			}
			$frame .= $chunk;
			$left -= strlen($chunk);
		}

		return $frame;
	}

	/*
	 * Читает не более $max_bytes, ожидая готовность сокета не дольше дедлайна.
	 * Возвращает строку, FALSE - при ошибке/таймауте/досрочном закрытии.
	 */
	private function _readSome($max_bytes, $deadline)
	{
		while (TRUE)
		{
			$left = $deadline - microtime(TRUE);
			$ready = $this->_waitIO(TRUE, FALSE, $left < 0 ? 0 : $left);
			if ($ready === -1)
			{
				return FALSE;
			}
			if ($ready === 0)
			{
				$this->_fail('Таймаут получения ответа от '.$this->_endpoint().' ('.$this->read_timeout.' с)');
				return FALSE;
			}

			$chunk = @socket_read($this->socket, $max_bytes, PHP_BINARY_READ);
			if ($chunk === FALSE)
			{
				$error = socket_last_error($this->socket);
				if ($this->_isWouldBlock($error) OR $this->_isInterrupted($error))
				{
					socket_clear_error($this->socket);
					if (microtime(TRUE) >= $deadline)
					{
						$this->_fail('Таймаут получения ответа от '.$this->_endpoint().' ('.$this->read_timeout.' с)');
						return FALSE;
					}
					continue;
				}

				$this->_fail('Ошибка чтения ответа от '.$this->_endpoint().': '.socket_strerror($error).' ('.$error.')');
				return FALSE;
			}

			if ($chunk === '')
			{
				$this->_fail('Соединение с '.$this->_endpoint().' закрыто до получения полного ответа');
				return FALSE;
			}

			return $chunk;
		}
	}

	/*
	 * Ожидает UDP-дейтаграмму. В отличие от прежней реализации не делает
	 * фиксированную паузу, а ждёт готовность сокета до udp_delay микросекунд.
	 */
	private function _readUdpReply()
	{
		$timeout = max(0, (float) $this->udp_delay / 1000000);
		$deadline = microtime(TRUE) + $timeout;

		while (TRUE)
		{
			$left = $deadline - microtime(TRUE);
			$ready = $this->_waitIO(TRUE, FALSE, $left < 0 ? 0 : $left);
			if ($ready === -1)
			{
				return '';
			}
			if ($ready === 0)
			{
				$this->_fail('Таймаут ожидания ответа UDP от '.$this->_endpoint().' ('.$timeout.' с)');
				return '';
			}

			$data = @socket_read($this->socket, 65535, PHP_BINARY_READ);
			if ($data === FALSE)
			{
				$error = socket_last_error($this->socket);
				if ($this->_isWouldBlock($error) OR $this->_isInterrupted($error))
				{
					socket_clear_error($this->socket);
					if (microtime(TRUE) >= $deadline)
					{
						$this->_fail('Таймаут ожидания ответа UDP от '.$this->_endpoint().' ('.$timeout.' с)');
						return '';
					}
					continue;
				}

				$this->_fail('Ошибка чтения ответа UDP от '.$this->_endpoint().': '.socket_strerror($error).' ('.$error.')');
				return '';
			}

			if ($data === '')
			{
				$this->_fail('Получен пустой ответ UDP от '.$this->_endpoint());
				return '';
			}

			return $data;
		}
	}

	/*
	 * Ждёт готовности сокета. Возвращает 1 - готов, 0 - таймаут, -1 - ошибка.
	 */
	private function _waitIO($readable, $writable, $timeout, $exceptional = FALSE)
	{
		$timeout = max(0, (float) $timeout);
		$deadline = microtime(TRUE) + $timeout;

		while (TRUE)
		{
			$left = $deadline - microtime(TRUE);
			if ($left < 0)
			{
				$left = 0;
			}
			$sec = (int) $left;
			$usec = (int) (($left - $sec) * 1000000);

			$read = $readable ? array($this->socket) : NULL;
			$write = $writable ? array($this->socket) : NULL;
			$except = $exceptional ? array($this->socket) : NULL;

			$ready = @socket_select($read, $write, $except, $sec, $usec);
			if ($ready === FALSE)
			{
				$error = socket_last_error($this->socket);
				if ($this->_isInterrupted($error))
				{
					socket_clear_error($this->socket);
					continue;
				}
				$this->_fail('Ошибка ожидания готовности сокета '.$this->_endpoint().': '.socket_strerror($error).' ('.$error.')');
				return -1;
			}
			if ($ready === 0)
			{
				return 0;
			}

			return 1;
		}
	}

	private function _effectivePort($protocol)
	{
		$port = (int) $this->port;

		if ($protocol === 1)
		{
			/* Совместимость с БД: там для TCP-контроллеров остался старый UDP-порт 1985. */
			if ($port === 1985 OR $port < 1 OR $port > 65535)
			{
				$port = (int) $this->tcp_port;
			}
		}
		elseif ($port < 1 OR $port > 65535)
		{
			$port = (int) $this->udp_port;
		}

		return $port;
	}

	private function _endpoint()
	{
		return $this->address.':'.($this->remote_port === NULL ? $this->port : $this->remote_port);
	}

	private function _isConnectInProgress($error)
	{
		if ($error === SOCKET_EINPROGRESS OR $error === SOCKET_EWOULDBLOCK)
		{
			return TRUE;
		}
		if (defined('SOCKET_EALREADY') AND $error === SOCKET_EALREADY)
		{
			return TRUE;
		}
		return FALSE;
	}

	private function _isWouldBlock($error)
	{
		if ($error === SOCKET_EWOULDBLOCK)
		{
			return TRUE;
		}
		if (defined('SOCKET_EAGAIN') AND $error === SOCKET_EAGAIN)
		{
			return TRUE;
		}
		return FALSE;
	}

	private function _isInterrupted($error)
	{
		return (defined('SOCKET_EINTR') AND $error === SOCKET_EINTR);
	}

	/*
	 * Выставляет единый для всего класса статус ошибки и пишет его в лог.
	 * socket_*() не бросают исключений, поэтому все ошибки обрабатываются
	 * по возвращаемым значениям и socket_last_error().
	 */
	private function _fail($message)
	{
		$this->result = self::RESULT_ERROR;
		$this->edesc = $message;

		$this->_log('phpMPTtcp: '.$message);
	}

	private function _log($message)
	{
		if (class_exists('Log'))
		{
			try
			{
				Log::instance()->add(Log::NOTICE, $message);
			}
			catch (Exception $e)
			{
				/* Ошибка логирования не должна скрывать исходную ошибку сокета. */
			}
		}
	}

	/*
	 * Расчет контрольной суммы (XOR) по строке/массиву.
	 * $to - длина кадра вместе с BCC; последний байт в XOR не входит.
	 */
	public function bcc($data, $from, $to)
	{
		$bcc = 0;
		$length = strlen($data);
		$limit = min((int) $to - 1, $length);

		for ($i = (int) $from; $i < $limit; $i++)
		{
			$bcc ^= ord($data[$i]);
		}

		return chr($bcc);
	}

	/*
	 * Из текстовых команд формирует бинарный набор (включая длину и BCC).
	 * $command - текст команды; commandParam и coordinate - её параметры.
	 */
	public function make_binary_command($command)
	{
		$known_commands = array(
			'GetVersion' => "\x56",
			'opendoor' => "\x4F",
			'opendoor_all' => "\x10",
			'text' => "\x46",
			'clearTablo' => "\x44",
			'scrolText' => "\x4A",
			'getPortState' => "\x53"
		);

		if ( ! is_string($command) OR ! isset($known_commands[$command]))
		{
			$this->_fail('Неизвестная команда: '.(is_scalar($command) ? $command : gettype($command)));
			return FALSE;
		}

		$code = $known_commands[$command];
		$this->codeCommand = ord($code);

		$ttr = $code.$this->coordinate.$this->commandParam;
		$length = strlen($ttr) + 2;
		if ($length > 255)
		{
			$this->_fail('Длина команды '.$length.' байт превышает максимум 255 байт');
			return FALSE;
		}

		$len_command = pack('C', $length);

		return $len_command.$ttr.$this->bcc($len_command.$ttr, 0, $length);
	}

	/*
	 * Выполнение команды $this->command: подключиться, отправить, разобрать ответ
	 * и обязательно закрыть сокет.
	 */
	public function execute()
	{
		$this->answer = '';
		$this->result = NULL;
		$this->edesc = '';

		if ( ! $this->connect())
		{
			$this->disconnect();
			return $this;
		}

		try
		{
			$_command = $this->make_binary_command($this->command);
			if ($_command !== FALSE)
			{
				$_answer = $this->sendCommand($_command);
				if ($this->result !== self::RESULT_ERROR)
				{
					$this->checkAnswer($_answer);
				}
			}
		}
		catch (Exception $e)
		{
			$this->_fail('Исключение при выполнении команды: '.$e->getMessage());
		}
		finally
		{
			$this->disconnect();
		}

		return $this;
	}

	public function checkAnswer($data)
	{
		$this->answer = '';

		if ( ! is_string($data) OR $data === '')
		{
			/* Не затираем более конкретную причину ошибки, уже записанную при соединении/чтении. */
			if ($this->result !== self::RESULT_ERROR)
			{
				$this->_fail('Ответ не получен или длина пакета 0');
			}
			return;
		}

		$length = strlen($data);
		if ($length < 5)
		{
			$this->_fail('Длина пакета '.$length.' байт меньше минимально допустимой (5 байт)');
			return;
		}
		if ($length > 255)
		{
			$this->_fail('Пакет больше 255 байт: получено '.$length.' байт');
			return;
		}

		$declared = ord($data[0]);
		if ($declared !== $length)
		{
			$this->_fail('Длина пакета '.$length.' не совпадает с указанной длиной '.$declared);
			return;
		}

		$bcc_received = ord($data[$length - 1]);
		$bcc_calculated = ord($this->bcc($data, 0, $length));
		if ($bcc_received !== $bcc_calculated)
		{
			$this->_fail(sprintf(
				'Неправильная контрольная сумма ответа. В ответе BCC=0x%02X, рассчитанная BCC=0x%02X',
				$bcc_received,
				$bcc_calculated
			));
			return;
		}

		$command_repeat = ord($data[2]);
		$result_code = ord($data[3]);

		if ($result_code !== 0)
		{
			$err_mess = array(
				1 => 'Ошибка контрольной суммы, команда не выполнена',
				2 => 'Ошибка длины, команда не выполнена',
				3 => 'Ошибка, неизвестная команда',
				4 => 'Ошибка подключенного оборудования'
			);
			$description = isset($err_mess[$result_code]) ? $err_mess[$result_code] : 'неизвестный код ошибки';
			$this->_fail('Команда выполнена с ошибкой '.$result_code.' ('.$description.')');
			return;
		}

		if ($this->codeCommand === NULL OR $command_repeat !== (int) $this->codeCommand)
		{
			$this->_fail('Получен ответ '.$command_repeat.' на команду '.$this->codeCommand);
			return;
		}

		$this->result = self::RESULT_OK;
		$this->edesc = 'OK';
		$this->answer = substr($data, 4, $length - 5);
	}

	public function sendtext($mess, $param)//вывод сообщения на табло
	{
		$this->command = 'text';
		$this->commandParam = $mess;
		$this->coordinate = $param;
		$this->execute();
		return;
	}

	/**реализация команды управления реле (дверями, воротами).
	 *
	 *@return возвращается весь класс $this, в котором надо анализировать result и
	 */
	public function openGate($mode)// открытие ворот с учетом режима работы
	{
		if ($mode == 0)//открываю дверь 0
		{
			$this->command = 'opendoor';
			$this->commandParam = "\x00";
			$this->execute();
			$this->_log('333 open door 0 '.$mode);
		}

		if ($mode == 1)//открываю дверь 1
		{
			$this->command = 'opendoor';
			$this->commandParam = "\x01";
			$this->execute();
			$this->_log('343 open door 1 '.$mode);
		}

		if ($mode == 2)//открываю все двери
		{
			$this->command = 'opendoor_all';
			$this->commandParam = "\x00";
			$this->execute();

			$this->command = 'opendoor';
			$this->commandParam = "\x01";
			$this->execute();
			$this->_log('357 open both door '.$mode);
		}

		if ($mode == 3)//открываю все двери
		{
			$this->command = 'opendoor_all';
			$this->commandParam = "\x00";
			$this->execute();
		}

		return $this;
	}
}
