<?php defined('SYSPATH') or die('No direct script access.');


/**
* @package    phpTablo
 * @category   Base
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru 
 
 */
class phpTablo extends phpMPTtcp{
	
	
	 public $isEnabled = false;            
	
	/* Общий ресурс "табло занято" (мьютекс). CVS выставляет его перед выводом
	 * своего сообщения, менеджер рекламы AdTablo читает и не выводит рекламу,
	 * пока мьютекс не истечёт. */
	 public $mutexName = NULL;
	 public $mutexTtl = 40;

	/* Контекст вывода для общего сервиса текущего состояния табло. Пока он не
	 * задан, подтверждённые команды в состояние не записываются. */
	 public $displayContext = NULL;

	/* Токен блокировки единой точки вывода (Tablo_Writer). */
	 protected $writerToken = NULL;

	 public function __construct($address, $port)
    {
        
		if($address != '') 
		{
			$this->isEnabled= true;
			
		
		$this->address = $address;
        $this->port = $port;
		
		} else {
			
			$this->result='Device disabled';
			$this->edesc='Device disabled';
		}
		
		//Log::instance()->add(Log::NOTICE, '23 '. Debug::vars($this)); exit;
    }
	
	/**
	 * Назначить мьютекс, который выставляется при каждой команде табло.
	 * Вызывается из CVS: $tablo->setMutex('tabloBusy_'.$id_gate, 40).
	 *
	 * @param  string  $name
	 * @param  integer $ttl секунды
	 * @return phpTablo
	 */
	public function setMutex($name, $ttl = 40)
	{
		$this->mutexName = $name;
		$this->mutexTtl = (int) $ttl;
		return $this;
	}

	/**
	 * Задать контекст вывода на табло.
	 *
	 * Вызывается один раз перед серией команд. Без контекста подтверждённая
	 * команда не записывается в текущее состояние.
	 *
	 * @param  integer $id_tablo  HL_PARAM.ID (для CVS это id_gate)
	 * @param  string  $source    adtablo | cvs | manual
	 * @param  mixed   $source_ref идентификаторы источника (массив)
	 * @param  array   $options   planned_ends_at — плановое время смены AdTablo
	 * @return phpTablo
	 */
	public function setDisplayContext($id_tablo, $source, $source_ref = array(), array $options = array())
	{
		$this->displayContext = array(
			'id_tablo'        => (int) $id_tablo,
			'source'          => (string) $source,
			'source_ref'      => $source_ref,
			'planned_ends_at' => isset($options['planned_ends_at']) ? (int) $options['planned_ends_at'] : 0,
		);

		return $this;
	}

	/**
	 * Захватить блокировку табло перед серией команд.
	 *
	 * Для одной серии блокировка удерживается на объекте до вызова
	 * releaseWriter() или до его уничтожения.
	 *
	 * @return boolean FALSE — команду нужно отложить
	 */
	protected function beginWriter()
	{
		if (empty($this->displayContext['id_tablo']))
			return TRUE;

		$id_tablo = (int) $this->displayContext['id_tablo'];
		$source   = isset($this->displayContext['source'])
			? (string) $this->displayContext['source']
			: '';

		if ($this->writerToken
			AND (int) $this->writerToken['id_tablo'] === $id_tablo
			AND $this->writerToken['source'] === $source)
		{
			return TRUE;
		}

		if ($this->writerToken)
		{
			$this->releaseWriter();
		}

		if ( ! class_exists('Tablo_Writer'))
			return TRUE;

		try
		{
			$token = Tablo_Writer::acquire($id_tablo, $source);
		}
		catch (Exception $e)
		{
			$this->log_display_error('блокировка вывода табло #'.$id_tablo.': '.$e->getMessage());
			return TRUE;
		}

		if ( ! $token)
			return TRUE;

		if ( ! empty($token['deferred']))
		{
			$this->result = 'Deferred';
			$this->edesc  = 'Табло занято другим выводом, команда отложена';
			return FALSE;
		}

		// После получения блокировки ещё раз проверяем приоритет CVS: пока
		// ждали, мьютекс мог быть выставлен другим процессом.
		if ($this->writer_must_defer($id_tablo))
		{
			try
			{
				Tablo_Writer::release($token);
			}
			catch (Exception $e)
			{
				$this->log_display_error('освобождение блокировки табло #'.$id_tablo.': '.$e->getMessage());
			}

			$this->result = 'Deferred';
			$this->edesc  = 'Табло занято сообщением CVS, команда отложена';
			return FALSE;
		}

		$this->writerToken = $token;

		return TRUE;
	}

	/**
	 * Дополнительная проверка приоритета после захвата блокировки.
	 *
	 * @param  integer $id_tablo
	 * @return boolean
	 */
	protected function writer_must_defer($id_tablo)
	{
		return FALSE;
	}

	/**
	 * Освободить блокировку вывода.
	 *
	 * @return void
	 */
	public function releaseWriter()
	{
		if ( ! $this->writerToken)
			return;

		if (class_exists('Tablo_Writer'))
		{
			try
			{
				Tablo_Writer::release($this->writerToken);
			}
			catch (Exception $e)
			{
				$this->log_display_error('освобождение блокировки табло: '.$e->getMessage());
			}
		}

		$this->writerToken = NULL;
	}

	/**
	 * Страховка от незакрытой серии команд.
	 */
	public function __destruct()
	{
		$this->releaseWriter();
	}

	/**
	 * @param  string $message
	 * @return void
	 */
	protected function log_display_error($message)
	{
		try
		{
			if (class_exists('Log'))
			{
				Log::instance()->add(Log::ERROR, 'Tablo_Writer: '.$message);
			}
		}
		catch (Exception $ignore)
		{
			// Ошибка логирования не должна прерывать вывод на табло.
		}
	}

	/**
	 * Зафиксировать подтверждённую команду в общем состоянии табло.
	 *
	 * Ошибка сервиса состояния не должна прерывать вывод на табло.
	 *
	 * @return void
	 */
	protected function record_display()
	{
		if ( ! $this->displayContext OR empty($this->displayContext['id_tablo']))
			return;

		if ($this->result !== 'OK')
			return;

		if ( ! class_exists('Tablo_Display'))
			return;

		try
		{
			Tablo_Display::confirm(
				$this->displayContext['id_tablo'],
				$this->command,
				$this->coordinate,
				$this->commandParam,
				$this->result,
				$this->displayContext
			);
		}
		catch (Exception $e)
		{
			$this->log_display_error('не удалось зафиксировать команду табло: '.$e->getMessage());
		}
	}

	public function execute()// выполнение команды $this->command  
	{
		//Log::instance()->add(Log::DEBUG, "39 tablo :tablo", array(':tablo'=>Debug::vars($this)));
		$name='tablo_'.$this->address;
		if(Cache::instance()->delete($name))//удалил старое значение табло
		{
			Log::instance()->add(Log::NOTICE, '43-0 cach :name удален успешно', array(':name'=>$name));
		} else {
			Log::instance()->add(Log::NOTICE, '43-1 cach :name НЕ удален', array(':name'=>$name));
		}
		Cache::instance()->set($name, Debug::vars($this), 3600);//сохранил новое значение табло
								
		
		if($this->isEnabled)
		{
			if($this->mutexName)
			{
				//Табло занято сообщением CVS. Менеджер рекламы не должен выводить рекламу.
				Cache::instance()->set($this->mutexName, serialize(array(
					'name' 		=> $this->mutexName,
					'time' 		=> date('Y-m-d H:i:s'),
					'command' 	=> $this->command,
				)), $this->mutexTtl);
			}

			if ( ! $this->beginWriter())
				return;

			$this->connect();
			$_command=$this->make_binary_command($this->command);
			$_answer=$this->sendCommand($_command);
		
			$this->checkAnswer($_answer);//заполняют свойства result и answer
			$this->record_display();
			$this->close();
		}
		return;
		
	}
	
}
