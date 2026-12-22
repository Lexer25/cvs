<?php

/*
 * phpMPT
 * Обмен с контроллером MPT по UDP.
 *
 * Формат кадра запроса: [LEN][CMD][PARAM...][BCC]
 * Формат кадра ответа:  [LEN][...][CMD][RESULT][DATA...][BCC]
 * LEN - полная длина кадра, включая LEN и BCC; BCC - XOR всех байт, кроме последнего.
 * ver 2.0 22.12.2026
 */

class phpMPT
{
    const RESULT_OK = 'OK';
    const RESULT_ERROR = 'Err';

    protected $socket = null;            /* holds the socket */
    public $address;            /* broker address */
    public $port;                /* broker port */
    private $connection = false;            /* stores connection */
    public $result;            /* результат выполнения команды */
    public $answer = '';            /* ответ на команду (если он должен быть) */
    public $command;            /* команда для выполнения */
    public $commandParam = '';            /* параметры команды */
    public $coordinate = '';            /* координаты вывода строки на табло */
    public $binCommand;            /* команда для выполнения */
    public $codeCommand;            /* код команды контроллера */
    public $udp_delay = 500000;            /* сколько ждать ответа UDP, микросекунд */
    public $edesc = '';            /* описание результата/ошибки */

    public function __construct($address, $port)
    {
        $this->address = $address;
        $this->port = $port;
        $this->udp_delay = 500000;
    }

    public function __destruct()
    {
        $this->disconnect();
    }

    /*
     * Создает UDP-сокет и назначает ему удаленного партнера.
     * Для UDP socket_connect() не проверяет доступность контроллера: успешное
     * завершение означает только то, что сокет связан с адресом и портом.
     */
    public function connect()
    {
        $this->disconnect();
        $this->result = null;
        $this->edesc = '';
        $this->answer = '';

        if (!is_string($this->address) || $this->address === '')
        {
            $this->_fail('Не задан адрес контроллера');
            return false;
        }

        $port = is_numeric($this->port) ? (int) $this->port : 0;
        if ($port < 1 || $port > 65535)
        {
            $this->_fail('Некорректный порт контроллера: '.(is_scalar($this->port) ? $this->port : gettype($this->port)));
            return false;
        }

        $socket = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if ($socket === false)
        {
            $error = socket_last_error();
            $this->_fail('Не удалось создать UDP-сокет: '.$this->_describeError($error));
            return false;
        }

        $this->socket = $socket;

        if (!@socket_connect($this->socket, $this->address, $port))
        {
            $error = socket_last_error($this->socket);
            $this->disconnect();
            $this->_fail('Не удалось связать UDP-сокет с '.$this->address.':'.$port.': '.$this->_describeError($error));
            return false;
        }

        $this->connection = true;
        return true;
    }

    /**
     * Закрывает сокет. Для UDP отдельного пакета разрыва соединения нет.
     */
    public function close()
    {
        $this->disconnect();
    }

    /*
     * Отправляет одну UDP-дейтаграмму и ожидает один ответ.
     * Возвращает строку с ответом либо false при ошибке (result = Err).
     */
    public function sendCommand($command)
    {
        if ($this->connection !== true || $this->socket === null)
        {
            $this->_fail('Нет установленного соединения с '.$this->address.':'.$this->port);
            return false;
        }

        if (!is_string($command) || $command === '')
        {
            $this->_fail('Пустая команда для отправки');
            return false;
        }

        $length = strlen($command);
        $written = @socket_write($this->socket, $command, $length);

        if ($written === false)
        {
            $error = socket_last_error($this->socket);
            $this->_fail('Ошибка отправки UDP-команды на '.$this->address.':'.$this->port.': '.$this->_describeError($error));
            return false;
        }

        if ($written !== $length)
        {
            $this->_fail('UDP: отправлена только часть дейтаграммы ('.$written.' из '.$length.' байт)');
            return false;
        }

        $this->_log('phpMPT-UDP-sendCommand '.$this->address.':'.$this->port.' timestamp '.microtime(true).' отправлен UDP пакет '.$this->_formatBytes($command));

        $reply = $this->_readUdpReply();
        if ($reply === false)
        {
            return false;
        }

        $this->_log('phpMPT-UDP-receiveCommand '.$this->address.':'.$this->port.' timestamp '.microtime(true).' получен ответ '.$this->_formatBytes($reply));
        return $reply;
    }

    public function disconnect()
    {
        if ($this->socket !== null)
        {
            @socket_close($this->socket);
        }

        $this->socket = null;
        $this->connection = false;
    }

    /*
     * Ожидает одну непустую UDP-дейтаграмму не дольше udp_delay микросекунд.
     * Таймаут и ошибка сокета выставляют result = Err и возвращают false.
     */
    private function _readUdpReply()
    {
        $timeout = max(0, (float) $this->udp_delay / 1000000);
        $deadline = microtime(true) + $timeout;
        $endpoint = $this->address.':'.$this->port;

        while (true)
        {
            $left = $deadline - microtime(true);
            if ($left < 0)
            {
                $left = 0;
            }

            $sec = (int) $left;
            $usec = (int) (($left - $sec) * 1000000);
            $read = array($this->socket);
            $write = null;
            $except = null;

            $ready = @socket_select($read, $write, $except, $sec, $usec);
            if ($ready === false)
            {
                $error = socket_last_error($this->socket);
                if ($this->_isInterrupted($error))
                {
                    socket_clear_error($this->socket);
                    continue;
                }

                $this->_fail('Ошибка ожидания ответа UDP от '.$endpoint.': '.$this->_describeError($error));
                return false;
            }

            if ($ready === 0)
            {
                $this->_fail('Таймаут ожидания ответа UDP от '.$endpoint);
                return false;
            }

            $reply = @socket_read($this->socket, 4096, PHP_BINARY_READ);
            if ($reply === false)
            {
                $error = socket_last_error($this->socket);
                if ($this->_isWouldBlock($error) || $this->_isInterrupted($error))
                {
                    socket_clear_error($this->socket);
                    if (microtime(true) >= $deadline)
                    {
                        $this->_fail('Таймаут ожидания ответа UDP от '.$endpoint);
                        return false;
                    }
                    continue;
                }

                $this->_fail('Ошибка чтения ответа UDP от '.$endpoint.': '.$this->_describeError($error));
                return false;
            }

            if ($reply === '')
            {
                $this->_fail('Получен пустой ответ UDP от '.$endpoint);
                return false;
            }

            return $reply;
        }
    }

    private function _isWouldBlock($error)
    {
        if ($error === SOCKET_EWOULDBLOCK)
        {
            return true;
        }
        if (defined('SOCKET_EAGAIN') && $error === SOCKET_EAGAIN)
        {
            return true;
        }
        return false;
    }

    private function _isInterrupted($error)
    {
        return defined('SOCKET_EINTR') && $error === SOCKET_EINTR;
    }

    private function _describeError($error)
    {
        $error = (int) $error;
        return $error.': '.socket_strerror($error);
    }

    private function _formatBytes($data)
    {
        $bytes = unpack('C*', $data);
        return is_array($bytes) ? implode(',', $bytes) : '';
    }

    /*
     * Выставляет единый статус ошибки и пишет описание в лог.
     */
    private function _fail($message)
    {
        $this->result = self::RESULT_ERROR;
        $this->edesc = $message;
        $this->answer = '';
        $this->_log('phpMPT: '.$message);
    }

    /*
     * Ошибка логирования не должна скрывать результат обмена с контроллером.
     */
    private function _log($message)
    {
        if (!class_exists('Log'))
        {
            return;
        }

        try
        {
            Log::instance()->add(Log::NOTICE, $message);
        }
        catch (Exception $e)
        {
            /* Логирование недоступно; исходная ошибка уже сохранена в edesc. */
        }
    }

    /*
     * Расчет контрольной суммы XOR.
     * $to - полная длина кадра вместе с BCC; последний байт в XOR не входит.
     */
    public function bcc($data, $from, $to)
    {
        $length = strlen($data);
        $start = max(0, (int) $from);
        $limit = min((int) $to - 1, $length);
        $bcc = 0;

        for ($i = $start; $i < $limit; $i++)
        {
            $bcc ^= ord($data[$i]);
        }

        return chr($bcc);
    }

    /*
     * Из текстовой команды формирует бинарный кадр, включая длину и BCC.
     * $command - имя команды; commandParam и coordinate - ее параметры.
     * Возвращает строку кадра либо false, если команда некорректна.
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
        );

        if (!is_string($command) || !isset($known_commands[$command]))
        {
            $this->_fail('Неизвестная команда: '.(is_scalar($command) ? $command : gettype($command)));
            return false;
        }

        $code = $known_commands[$command];
        $this->codeCommand = ord($code);

        $coordinate = ($this->coordinate === null) ? '' : $this->coordinate;
        $commandParam = ($this->commandParam === null) ? '' : $this->commandParam;
        if (!is_scalar($coordinate) || !is_scalar($commandParam))
        {
            $this->_fail('Параметры команды должны быть строками');
            return false;
        }

        $ttr = $code.(string) $coordinate.(string) $commandParam;
        $length = strlen($ttr) + 2;
        if ($length > 255)
        {
            $this->_fail('Длина команды '.$length.' байт превышает максимум 255 байт');
            return false;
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
        $this->result = null;
        $this->edesc = '';

        if (!$this->connect())
        {
            $this->disconnect();
            return;
        }

        try
        {
            $_command = $this->make_binary_command($this->command);
            if ($_command !== false)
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
    }

    /*
     * Проверяет полученный UDP-пакет и заполняет result, edesc и answer.
     */
    public function checkAnswer($data)
    {
        $this->answer = '';

        if (!is_string($data) || $data === '')
        {
            /* Не затираем более конкретную причину, уже записанную при чтении. */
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
                4 => 'Ошибка подключенного оборудования',
            );
            $description = isset($err_mess[$result_code]) ? $err_mess[$result_code] : 'неизвестный код ошибки';
            $this->_fail('Команда выполнена с ошибкой '.$result_code.' ('.$description.')');
            return;
        }

        if ($this->codeCommand === null || $command_repeat !== (int) $this->codeCommand)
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
    }

    /*
     * Открытие ворот с учетом режима работы.
     * Для составных режимов выполняются все команды; если хотя бы одна завершилась
     * ошибкой, итоговый result = Err, а edesc содержит список неудачных шагов.
     */
    public function openGate($mode)// открытие ворот с учетом режима работы
    {
        if (!is_numeric($mode))
        {
            $this->_fail('Неизвестный режим открытия ворот: '.(is_scalar($mode) ? $mode : gettype($mode)));
            return;
        }

        $steps = array(
            0 => array(array('opendoor', "\x00")),
            1 => array(array('opendoor', "\x01")),
            2 => array(array('opendoor', "\x00"), array('opendoor', "\x01")),
            3 => array(array('opendoor_all', "\x00"), array('opendoor', "\x01")),
        );

        $mode = (int) $mode;
        if (!isset($steps[$mode]))
        {
            $this->_fail('Неизвестный режим открытия ворот: '.$mode);
            return;
        }

        $this->coordinate = '';
        $failures = array();

        foreach ($steps[$mode] as $step)
        {
            $this->command = $step[0];
            $this->commandParam = $step[1];
            $this->execute();

            if ($this->result !== self::RESULT_OK)
            {
                $failures[] = $step[0].' ('.ord($step[1]).'): '.(string) $this->edesc;
            }
        }

        if (count($steps[$mode]) > 1 && !empty($failures))
        {
            $this->_fail('Не все команды открытия выполнены: '.implode('; ', $failures));
        }
    }
}
