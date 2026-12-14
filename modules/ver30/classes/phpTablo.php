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

	public function execute()// выполнение команды $this->command  
	{
		//Log::instance()->add(Log::DEBUG, "39 tablo :tablo", array(':tablo'=>Debug::vars($this)));
		$name='tablo_'.$this->address;
		if(Cache::instance()->delete($name))//удалил старое значение табло
		{
			Log::instance()->add(Log::NOTICE, '43-0 cach :name удален успешно', array('43'=>$name));
		} else {
			Log::instance()->add(Log::NOTICE, '43-1 cach :name НЕ удален', array('43'=>$name));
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

			$this->connect();
			$_command=$this->make_binary_command($this->command);
			$_answer=$this->sendCommand($_command);
		
			$this->checkAnswer($_answer);//заполняют свойства result и answer
			$this->close();
		}
		return;
		
	}
	
}
