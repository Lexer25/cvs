<?php defined('SYSPATH') OR die('No direct access allowed.');
/**
*4.05.2025 Вспомогательные функции для работы парковочной системы
*/
class Model_Cvss extends Model {
	
	/**Провка: находится ли номер видеокамеры в настройках?
	*@param $cam номер видеокамеры
	*/
	public static function checkCamIsPresent ($cam) // 
	{
	$sql='select hlp.id_cam from hl_param hlp
	where hlp.id_cam='.$cam;
	return( DB::query(Database::SELECT, $sql)
			->execute(Database::instance('fb'))
			->get('ID_CAM') >0);
	}
	
	/**Провка: находится ли полученный IP в настройках?
	*@param $cam номер видеокамеры
	*/
	public static function checkIpIsPresent ($ip) // 
	{
	$sql='select distinct hlp.box_ip from hl_param hlp
		where hlp.box_ip=\''.$ip.'\'';
	return( DB::query(Database::SELECT, $sql)
			->execute(Database::instance('fb'))
			->get('BOX_IP') >0);
	}

		
	/**Получить id ворот по номеру видеокамеры
	*@param $cam номер видеокамеры
	*/
	public static function getGateFromCam ($cam) // 
	{
	$sql='select hlp.id from hl_param hlp
	where hlp.id_cam='.$cam;
	return( DB::query(Database::SELECT, $sql)
			->execute(Database::instance('fb'))
			->get('ID'));
	}
	
	
	/**Получить id ворот по IP адресу контроллера
	*@param $cam номер видеокамеры
	*/
	public static function getGateFromBoxIp ($ip, $port) // 
	{
	$sql='select hlp.id from hl_param hlp
	where hlp.box_ip=\''.$ip.'\'
	and hlp.channel='.$port;
	return( DB::query(Database::SELECT, $sql)
			->execute(Database::instance('fb'))
			->get('ID'));
	}
	
	
	
	
	
	/**Проверка: не повторное ли это событие?
	* 4.05.2025
	*cvs иногда присылала повторно событие
	*@param $id_event номер события
	*@return bool true - событие уникальное
	*/
	public static function isEventUniq ($id_event) // 
	{
		return true;
	}
	
	//24.07.2025 удаляю кого-нибудь из гаража, кто находится на стоянке
	public function delAnyIdPepOnPlace($id_garage,$id_parking)
	{
		$sql='select first 1 hli.id_pep from hl_inside hli
			left join people p on hli.id_pep=p.id_pep
			left join hl_orgaccess hlo on hlo.id_org=p.id_org
			where hlo.id_garage='.$id_garage.'
			and hli.counterid='.$id_parking;
		
		$_id_pep = DB::query(Database::SELECT, $sql)
			->execute(Database::instance('fb'))
			->get('ID_PEP');
		

		
		if(is_null($_id_pep))
		{
			Log::instance()->add(Log::DEBUG, 'Line 88 при выезде удалять некого. id_pep = :_id_pep. ', array(':_id_pep'=>Debug::vars($_id_pep)));
			return;

		}			
			
		$sql='delete from hl_inside hli
			where hli.id_pep='.$_id_pep;
		try
			{
				$query = DB::query(Database::DELETE, iconv('UTF-8', 'CP1251',$sql))
				->execute(Database::instance('fb'));
				Log::instance()->add(Log::DEBUG, 'Line 78 people :id_pep из паркинга :id_parking удалени успешно. ', array(':id_pep'=>$this->id_pep, ':id_parking'=>$this->id_parking));
				
			} catch (Exception $e) {
				Log::instance()->add(Log::DEBUG, 'Line 78 '. $e->getMessage());
							
			}
		
	}
	
	
	/**20.07/2025 основной модуль анализа разрешения на въезд
	* события 
	*
	*
	const UNKNOWNCARD=1;
		const DISABLEDCARD=2;
		const CARDEXPIRED=3;
		const DISABLEDUSER=4;
		const ACCESSDENIED=5;
		const VALID=0;
		
	const CARLIMITEXCEEDED=81;//нет мест
				const UNKNOWNCARD=46;//неизвестная карта
				const DISABLEDCARD=65;//карта неактивна
				const CARDEXPIRED=65;//срок действия карты истек
				const DISABLEDUSER=65;//пользователь неактивен
				const ACCESSDENIED=65;//доступ запрещен
				const DISABLEDCARD=40;//идентификатор неактивный
		
	*/
	
	public function mainAnalysis(Identifier $identifier, phpCVS $cvs)
	{
		 Log::instance()->add(Log::NOTICE, '134 start mainAnalysis');
		// Log::instance()->add(Log::NOTICE, '729 identifier :data', array(':data'=>Debug::vars($identifier)));
		// Log::instance()->add(Log::NOTICE, '730 cvs :data', array(':data'=>Debug::vars($cvs)));
		//формирую информацию о паркинге (нужные режимы его работы
		
		$parking = new Parking($cvs->id_parking);
		Log::instance()->add(Log::NOTICE, '614 :key Начал работу mainAnalysis для key=:key ворота :id_gate isEnter :isEnter', array(':key'=>$identifier->id, ':id_gate'=>$cvs->id_gate, ':isEnter'=>$cvs->isEnter));
		//начинаю анализ
		//начинаю проверку полученного идентификатора. grz
		//$identifier=new Identifier($grz);
		if(!$identifier->status==Identifier::VALID){
			//зафиксировать в журнале отказ от дальнейшей обработки
			Log::instance()->add(Log::NOTICE, '675 :key identifier :key не валидна status=:status. Завершаю обработку.',
				array(
					':key'=>$identifier->id,
					':status'=>$identifier->status
					));
	//echo Debug::vars('153', $identifier->status);exit;		
			$result= Events::UNKNOWNCARD;
			switch($identifier->status){
				case Identifier::UNKNOWNCARD:
					$result= Events::UNKNOWNCARD;
				break;
				case Identifier::DISABLEDCARD:
					$result= Events::DISABLEDCARD;
				break;
				case Identifier::CARDEXPIRED:
					$result= Events::CARDEXPIRED;
				break;
				case Identifier::DISABLEDUSER:
					$result= Events::DISABLEDUSER;
				break;
				default:
				
				break;
				
			}
			//$result = Events::DISABLEDCARD;
			
			return $result;
			//exit;
		} 
		Log::instance()->add(Log::NOTICE, '132 :key identifier :key валидна status=:status, ворота :id_gate. result :result. Продолжаю обработку.',
				array(
					':key'=>$identifier->id,
					':status'=>$identifier->status,
					':id_gate'=>$cvs->id_gate,
					//':result'=>$result,
					));
		
		//Теперь надо собрать данные для дальнейшего анализа
		
		//надо иметь информацию и о воротах, откуда пришел ГРЗ
						
			
		//если у ГРЗ есть гараж, то надо делать только проверки свободных мест.
		//если же гаража нет, то надо проверять категорию доступа.	

//======== нет гаража ========================		
		if(is_null($identifier->id_garage)) //гаража нет.
		{
			Log::instance()->add(Log::NOTICE, '706 identifier :key гаража не имеет. Проверяю категории доступа',
				array(
					':key'=>$identifier->id,
					':status'=>$identifier->status
					));
			//тут надо вызвать метод анализа без гаража, только по категории доступа.
			//результат анализа - можно или нельзя!
			
//ГАРАЖА НЕТ!!!			
			if($cvs->isEnter) {//если въезд 
			//checkInPlace - проверка нахождения на территории
			
				if ($cvs->checkAccessForNonGarage($identifier->id_pep))//есть ли разрешение по категориям доступа?
				{
					if($identifier->checkInPlace()) return Events::WOK;//повторный въезд разрешен
					return Events::OK;//въезд разрещен
				} else {
					return Events::ACCESSDENIED;//въезд запрещен, нет разрешения категориии доступа
				}
			} else { //если это выезд,
				if ($cvs->checkAccessForNonGarage($identifier->id_pep)) return Events::OK;//есть ли разрешение по категориям доступа?
				return Events::ACCESSDENIED;
			}

		} 
//========== есть гараж ===========================		
//ГАРАЖ ЕСТЬ!!!			
		//надо иметь информацию о гараже.
			$garage=new Garage($identifier->id_garage);//это - модель гаража, куда едет ГРЗ. Этот параметр беретс из $identifier->id_garage, но для отладки использую фиксировнное значение  $id_garage
				
		Log::instance()->add(Log::NOTICE, '190 :key identifier :key имеет гараж :garage.',
				array(
					':key'=>$identifier->id,
					':garage'=>$identifier->id_garage
					));
			//тут надо вызвать метод анализа при наличии гаража.
			//результат анализа:
			//-въезд разрешен (т.е. места есть).
			//въезд запрещен (т.е. мест нет)
			if(!$cvs->checkAccess($garage->id_parking)){ //тут $garage->id_parking - список парковок, на которых расположены машиноместа гаража
				//ворота, куда подъехал автомобиль, не содержит парковочных мест гаража, разрешенных этому ГРЗ.
				//въезд запрещен
				Log::instance()->add(Log::NOTICE, '203 identifier :key подъехала к чужим воротам.',
				array(
					':key'=>$identifier->id,
					':status'=>$identifier->status
					));
				return Events::ACCESSDENIED;				
			} 
				Log::instance()->add(Log::NOTICE, '216 :key identifier :key подъехала к своим воротам.',
				array(
					':key'=>$identifier->id,
					':status'=>$identifier->status
					));
				
//ВЪЕЗД!!!				//въезд разрешен, анализирую загрузку гаражей
				if($cvs->isEnter) {//если въезд
				
				
				/**22.12.2026 */
				if(!Setting::get('CHECKPLACEENABLE', 0)) return Events::OK_NOCOUNT;//въезд разрещен, т.к. подсчет вообще отключен.
				/**27.10.2025 */
				if($garage->not_count) return Events::OK;//въезд разрещен, т.к. подсчет для этого гаража отключен.
				
					if(insideList::checkGrzInParking($identifier)) //ГРЗ уже на парковке
					{
							Log::instance()->add(Log::NOTICE, '232 :key identifier :key id_pep :id_pep уже находится на парковке.',
				array(
					':key'=>$identifier->id,
					':id_pep'=>$identifier->id_pep,
					));
						return Events::G_WOK;	//w dubble OK повторный въезд
					} else {
					
						if(insideList::checkIdPepInParking($identifier)) //id_pep уже на парковке, но под другим идентификатором
							{
									Log::instance()->add(Log::NOTICE, '243 :key identifier :key НЕ на парковке, но его владелец id_pep :id_pep уже НА парковке под другим идентификтором.',
						array(
							':key'=>$identifier->id,
							':id_pep'=>$identifier->id_pep,
							));
								return Events::G_WOK_PEP;	//повторный въезд по владельцу
							}
					}
				
					if($cvs->checkPHPin($garage)){//если в гараже есть места
						
						//въезд разрешен
						
						return Events::G_OK_PLACE;	//есть места
					} else {
						//въезд запрещен (нет мест)
						//но этот id_pep может уже стоять в гараже, и тогда надо запустить... повторный въезд
						
						return Events::CARLIMITEXCEEDED;	
					}
//ВЫЕЗД!!!
				} else {//если выезд
				
					if(insideList::checkGrzInParking($identifier))//ГРЗ на парковке
					{ 
						return Events::G_OK;//просто штатный выезд			
					} else {
						return Events::G_OK_2;//выезд без въезда	
					}						
					
				}
 	
			
		Log::instance()->add(Log::NOTICE, '808 Анализа :key для ворот :id_gate завершен с результатом :data', array(':key'=>$identifier->id, ':id_gate'=>$cvs->id_gate, ':data'=>$permission));;
		return Events::UNKNOWNRESULT;
	}


/**20.07.2025
	*	Процедура управления воротами
	*
	*/
	public function gateControl(Identifier $identifier, phpCVS $cvs)
	{
		//===============================================================
		//Этап 3. Проверка на работу в режиме ТЕСТ	
		//если включен режим Тест (в конфигураторе, файл config), то надо возращать результат 145 (прохода в режиме Тест).
		//результатом работы этого этапа является:
		//коррекция сообщения для вывода на табло cvs->eventdMess 
	   Log::instance()->add(Log::NOTICE, '223 start gateControl'); 
	  // Log::instance()->add(Log::NOTICE, '223 start gateControl :data', array(':data'=>Debug::vars($cvs))); 
	  // Log::instance()->add(Log::NOTICE, '223- tablo :mess ', array(':mess'=>iconv('windows-1251','UTF-8', $cvs->eventdMess))); 
		$t1=microtime(1);	
	   $config = Kohana::$config->load('config');
		if(Arr::get($config, 'testMode'))
		{
			$cvs->code_validation=50;//разрешить проезд
			//$cvs->code_validation=145;//разрешить проезд
			$cvs->eventdMess='OPEN in TEST MODE:'.date('H:i:s', time());
			Log::instance()->add(Log::NOTICE, '196 включен режим testMode. Пропускаю всех вподряд. Validation '.$cvs->code_validation); 
				
				$direct='выезд';
				if($cvs->isEnter) $direct='въезд';
		
			Log::instance()->add(Log::NOTICE, '200 TEST MODE id_gate = :id_gate ip=:ip channel=:channel id_dev=:id_dev key=:key direct=:direct validate=:validate eventdMess=:eventdMess ', 
					array(':id_gate'=>$cvs->id_gate, 
							':ip'=>$cvs->box_ip,
							':channel'=>$cvs->ch,
							':id_dev'=>$cvs->id_dev,
							':key'=>$identifier->id,
							':direct'=>$direct,
							':validate'=>$cvs->code_validation,
							));	
			
		}
		
		//===============================================================
		//Этап 4: опеределение режимов работы реле. Возможно, надо делать что-то более хитрое, чем просто щелкнуть реле.
		//результатом работы этого этапа является:
		//коррекция свойства ворот cvs->eventdMess 
		//теперь определяю каким реле щелкать.
	
		//получаю список ворот (из файла config), которые работают в реверсивном режиме (одни ворота и на въезд, и на выезд)
		//от этого лучше отказаться, и монтировать выходы реле параллельно.
		// но пока у нас получается режим "Одна дверь на два считывателя", реализованная программно.
		$reverseList=Arr::get($config, 'reverseGate');
				
		
		//Тут надо помнить, что ворота cvs рассматриваются как комплексное устройство, и у него нет понятия двери (канал, реле), а есть режим работы mode
		//при выполнеии команды opendoor реле работают в зависимости от режима mode
		//$mode ==0 открываю дверь 0
		//$mode ==1 открываю дверь 1
		//$mode ==2 открываю все двери поочередно
		//$mode ==3 открываю все двери сразу одной командой
		//этот режим и надо явно указать для правильного управления воротами.
		
		if(in_array($cvs->id_gate,$reverseList))
		{
			$cvs->mode = 2;//если режим работы Реверсивные ворота, то щелкаю обоими реле
			Log::instance()->add(Log::NOTICE, '215 :key реверсивный режим для ворот '.$cvs->id_gate.'. открываю оба реле', array(':key'=>$identifier->id)); 
			//блокировка противоположного въезда на некоторое время, чтобы не "поймать" выезжающий UHF или ГРЗ
			foreach($reverseList as $key=>$value)
			{
				
				if ($cvs->id_gate != $value) 
				{
					$delayReversRepeat=Setting::get('delayReversRepeat', 120);//время блокировки смежный ворот при выезде
					
					Log::instance()->add(Log::DEBUG, 'Line 338 блокировка   ворот :id_gate gateBlock_:id_gate включена на время delayReversRepeat :delayReversRepeat секунд до :ct. ', array(':id_gate'=>$value, ':delayReversRepeat'=>$delayReversRepeat, ':ct'=>$this->calcTime($delayReversRepeat)));
				
					Cache::instance()->set('gateBlock_'.$value, array('name'=>'gateBlock_'.$value, 'id_gate_reverse'=>$value), $delayReversRepeat);//запрещаю проезд через другие ворота из списка реверсивных
				
				} else {//пока там две записи - будет работать нормально, будет запрещен въезд только в одни - противоположные - ворота
					Log::instance()->add(Log::DEBUG, 'Line 343 блокировка   ворот :id_gate НЕ включена. ', array(':id_gate'=>$value));
				}
				
			}
			
			
		} else {
			$cvs->mode = $cvs->ch;//если режим НЕ реверсивный, то режим равен номеру канала
			Log::instance()->add(Log::NOTICE, '219 Не реверсивный режим. открываю реле '. $cvs->ch); 
		}
	
		
		
		//===============================================================
		
		

		//Этап 5: управление внешими стройствами по результатам валидации
		
		$tablo=new phpTablo($cvs->tablo_ip, $cvs->tablo_port);
		//Мьютекс табло: менеджер рекламы AdTablo не выводит рекламу, пока CVS показывает сообщение.
		$tablo->setMutex('tabloBusy_'.$cvs->id_gate, 40);
		//Контекст текущего состояния табло: все подтверждённые команды этого проезда
		//относятся к табло id_gate и источнику CVS.
		$tablo->setDisplayContext($cvs->id_gate, 'cvs', array('id_gate' => (int) $cvs->id_gate));
		
		
			
		 switch($cvs->code_validation){
		
			//проез разрешен по категориям доступа
			case events::WOK : //повторный проезд разрешен, категория
			case events::OK : //проезда разрешен, категория
			
			//проезд разрешен по наличию гаражей
							
			case events::G_OK_PLACE : //15 въезд разрешен по наличию гаража, места есть
			case events::G_WOK_PEP : //16 повторный въезд разрешен.Этого ГРЗ на парковке нет, но есть этот пипел
			case events::G_WOK : //18 повторный въезд разрешен .Этот ГРЗ уже есть на парковке
			case events::G_OK : //17 выезд разрешен, имеется гараж, на парковке находится
			case events::G_OK_2 : //14 выезд разрешен без въезда, имеется гараж, на парковке не находится
			
			$mpt=new phpMPTtcp($cvs->box_ip, $cvs->box_port);//создаю экземпляр контроллера МПТ
				if(!Arr::get($config, 'debug')) {
						$mpt->openGate($cvs->mode);// если режим отладки НЕ включен, то даю команду открыть ворота
				} else {
					$mpt->result ='OK';
				}			
				// команда ушла в контроллер - дублирую её в MQTT
				$this->mqttGate($cvs, $identifier, $cvs->mode, (bool) Arr::get($config, 'debug'));
				//============= даю в цикле команды на открытие ворот. Цикл сделан на случай потери связи, и был актуален для UDP
					$i=0;
					while($mpt->result !='OK' AND $i<2)// делать до 2 попыток
					{
						Log::instance()->add(Log::DEBUG, '155-0 Команда открыть ворота '.$cvs->box_ip.':'.$cvs->box_port.' выполнена неудачно: '.$mpt->result.' desc '.$mpt->edesc.'. timestamp '.microtime(true).'. Команда Открыть ворота повторяется еще раз, попытка '.$i.' time_from_start='.number_format((microtime(1) - $t1), 3));
						if(!Arr::get($config, 'debug')) $mpt->openGate($cvs->mode);// открыть ворота
						$i++;
					}
				if($mpt->result == 'err')//регистр важен:  phpMPTtcp выставляет именно 'err'
				{
					Log::instance()->add(Log::NOTICE, '138 Событие 50. Не смог открыть ворота в течении 10 попыток. Видеокамера '.$cvs->cam.' ('.$direct.') ГРЗ '.$identifier->id.' контролер IP='.$cvs->box_ip.':'.$cvs->box_port.' Режим шлюза '.$cvs->mode.' Ответ '.$mpt->result.' edesc '.$mpt->edesc);		
				} else 
				{
					
					Log::instance()->add(Log::DEBUG, '155-1 Команда открыть ворота gate :gate '.$cvs->id_gate.' '.$cvs->box_ip.':'.$cvs->box_port.' выполнена успешно');
						
						//Ворота открылись успешно, надо добавлять ГРЗ в таблицу inside в зависиммочти от направления движения
						
						$inside= new insideList;
						$inside->id_card=$identifier->id;
						$inside->id_pep=$identifier->id_pep;
						$inside->id_parking=$cvs->id_parking;
						
						if($cvs->isEnter==1) {// въезд
							$inside->addToInside();
							Log::instance()->add(Log::NOTICE, '378 добавляю в HL_inside :key id_pep :id_pep, id_parking :id_parking ', array(':key'=> $inside->id_card,':id_pep'=> $inside->id_pep,':id_parking'=> $inside->id_parking));
						} else { //это выезд
							//обработка для С гаражом и Без гаража - разная.
							//без гаража - надо только удалить этого id_pep из таблицы inside
							//а если с гаражом, то надо проверить присутсвие, и если пипел не на парковке, то удалять кого-нибудь.
							
					
							if(is_null($identifier->id_garage)) //если нет гаража
							{
									Log::instance()->add(Log::NOTICE, '397 :key это выезд без гаража', array(':key'=> $inside->id_card));	
									$inside->delFromInside();//если на парковке, то удаляю пипла по его id_pep
							} else {//если есть гараж
								if($identifier->checkInParking($cvs->id_parking))
								{
									Log::instance()->add(Log::NOTICE, '397 :key НА парковке', array(':key'=> $inside->id_card));
									$inside->delFromInside();//если на парковке, то удаляю пипла по его id_pep
								} else {
									Log::instance()->add(Log::NOTICE, '397 :key НЕ на парковке', array(':key'=> $inside->id_card));
										Log::instance()->add(Log::NOTICE, '423-0 Выехал Удаляю grz :grz id_pep=:id_pep id_garage=:id_garage id_parking = :id_parking, которого не было на стоянке. Удаляю кого нибудь из этого гаража на этой парковке.', array(
											':grz'=>$identifier->id,
											':id_pep'=>$identifier->id_pep,
											':id_garage'=>$identifier->id_garage,
											':id_parking'=>$cvs->id_parking,
											
											));
										$this->delAnyIdPepOnPlace($identifier->id_garage, $cvs->id_parking);//удаляю кого-нибудь

									}
							}
						}
						 
						
				}
					//теперь занимаюсь выводом информации на табло
				
				$tablo->command='clearTablo';
				if(!Arr::get($config, 'debugTablo')) $tablo->execute(); 		
					
				$tablo->command='text';// вывод ГРЗ на табло
				$tablo->commandParam=$identifier->id;
				$tablo->coordinate="\x00\x00\x02";
				if(!Arr::get($config, 'debugTablo')) $tablo->execute();
				
				$tablo->command='scrolText';// вывод сообщений на табло
				$tablo->commandParam=$cvs->eventdMess;
				$tablo->coordinate="\x08\x00\x02\x01";
				$this->mqttTablo($cvs, $identifier, $tablo, 2);
				if(!Arr::get($config, 'debugTablo'))
				{
					$tablo->execute();
					$this->logTabloMessage($cvs, $identifier, $tablo);
				}
				
				
			 break;
			 case 46 : //неизвестная карта
			 case 8 : 
			 case 9 : 
			 case 10 : 
			 case 11 : 
			 case Events::DISABLEDCARD : //карта неактивна код события 40
			 case Events::CARDEXPIRED : //срок действия карты истек код события 41
			 
					//для неизвестной карты открывать ворота НЕ надо, поэтому экземпляр МПТ не создается.
					//работаю только с табло
				$tablo->command='clearTablo';
				if(!Arr::get($config, 'debugTablo')) $tablo->execute(); 	
				
				
				
				
				$tablo->command='text';// вывод ГРЗ на табло
				$tablo->commandParam=$identifier->id;
				$tablo->coordinate="\x00\x00\x03";
				if(!Arr::get($config, 'debugTablo')) $tablo->execute();
				

				
				$tablo->command='scrolText';// вывод сообщений на табло
				$tablo->commandParam=$cvs->eventdMess;
				$tablo->coordinate="\x08\x00\x03\x01";
				$this->mqttTablo($cvs, $identifier, $tablo, 3);
				if(!Arr::get($config, 'debugTablo'))
				{
					$tablo->execute();
					$this->logTabloMessage($cvs, $identifier, $tablo);
				}
				

				
				
			 break;
			 
			case 65 : //проезд запрещен (нет прав на проезд в этот гараж)
				//тут же можно сделать проверку: может, имеется разрешение на въезд в другой паркинг?
					
				$tablo->command='clearTablo';
				if(!Arr::get($config, 'debugTablo')) $tablo->execute(); 		
				
				
				$tablo->command='text';// вывод ГРЗ на табло
				$tablo->commandParam=$identifier->id;
				$tablo->coordinate="\x00\x00\x04";
				if(!Arr::get($config, 'debugTablo')) $tablo->execute();
						

				
				$tablo->command='scrolText';// вывод сообщений на табло
				$tablo->commandParam=$cvs->eventdMess;
				$tablo->coordinate="\x08\x00\x04\x01";
				$this->mqttTablo($cvs, $identifier, $tablo, 4);
				if(!Arr::get($config, 'debugTablo'))
				{
					$tablo->execute();
					$this->logTabloMessage($cvs, $identifier, $tablo);
				}
								
			
			
				
			 break;
			 
			 case 81 : //проезд запрещен (нет мест в гаражах)
				//тут же можно сделать проверку свободных мест на другой парковке	
					
				$tablo->command='clearTablo';
				if(!Arr::get($config, 'debugTablo')) $tablo->execute(); 	
					
					
				
				$tablo->command='text';// вывод ГРЗ на табло
				$tablo->commandParam=$identifier->id;
				$tablo->coordinate="\x00\x00\x06";
				if(!Arr::get($config, 'debugTablo')) $tablo->execute();
				

				
				$tablo->command='scrolText';// вывод сообщений на табло
				$tablo->commandParam=$cvs->eventdMess;
				$tablo->coordinate="\x08\x00\x06\x01";
				$this->mqttTablo($cvs, $identifier, $tablo, 6);
				if(!Arr::get($config, 'debugTablo'))
				{
					$tablo->execute();
					$this->logTabloMessage($cvs, $identifier, $tablo);
				}
					

			 break;
			 
			 
			 default: //код валидации не обрабатывается.
			 
				Log::instance()->add(Log::NOTICE, "244 Неизвестный код валидации. Ворота не открываются, на табло ничего не выводится ". $cvs->code_validation);
			
			 
			 break;
		 }

		 // Серия команд табло завершена: освобождаем общую блокировку вывода,
		 // чтобы диспетчер рекламы смог продолжить работу.
		 $tablo->releaseWriter();
		
	}
	
	/**
	 * Дублирование команды открытия ворот в MQTT.
	 *
	 * @param  phpCVS     $cvs
	 * @param  Identifier $identifier
	 * @param  int        $mode
	 * @param  bool       $debug
	 * @return void
	 */
	protected function mqttGate(phpCVS $cvs, Identifier $identifier, $mode, $debug)
	{
		switch ((int) $mode)
		{
			case 0:
				$doors = array(0);
			break;
			case 1:
				$doors = array(1);
			break;
			default:
				$doors = array(0, 1);
			break;
		}

		Mqtt_Publisher::instance()->gate($cvs, 'opendoor', array(
			'mode'      => (int) $mode,
			'doors'     => $doors,
			'plate'     => $identifier->id,
			'direction' => $cvs->isEnter ? 'enter' : 'exit',
			'debug'     => (bool) $debug,
		));
	}

	/**
	 * Дублирование команд табло в MQTT: clearTablo, text, scrolText.
	 *
	 * @param  phpCVS     $cvs
	 * @param  Identifier $identifier
	 * @param  phpTablo   $tablo
	 * @param  int        $screen номер экрана в координате (2, 3, 4, 6)
	 * @return void
	 */
	protected function mqttTablo(phpCVS $cvs, Identifier $identifier, phpTablo $tablo, $screen)
	{
		if ( ! $tablo->isEnabled)
			return;

		$debug = (bool) Arr::get(Kohana::$config->load('config'), 'debug');
		$page  = chr((int) $screen);
		$mqtt  = Mqtt_Publisher::instance();

		$data = array('screen' => (int) $screen, 'debug' => $debug);

		$mqtt->tablo($cvs, 'clearTablo', NULL, NULL, $data);

		$mqtt->tablo($cvs, 'text', "\x00\x00".$page, $identifier->id, $data);

		$mqtt->tablo($cvs, 'scrolText', "\x08\x00".$page."\x01", $cvs->eventdMess, $data);
	}

	/**
	 * Зафиксировать в журнале AdTablo сообщение, выведенное CVS на табло.
	 *
	 * В AD_LOG записывается запись с ID_TASK = NULL и EXTERNALMESS, равным
	 * надписи на табло: ГРЗ и сообщение события. Ошибки журнала AdTablo
	 * не должны влиять на работу CVS, поэтому они только пишутся в лог.
	 *
	 * @param  phpCVS     $cvs
	 * @param  Identifier $identifier
	 * @param  phpTablo   $tablo
	 * @return void
	 */
	protected function logTabloMessage(phpCVS $cvs, Identifier $identifier, phpTablo $tablo)
	{
		if ( ! $tablo->isEnabled)
			return;

		if ( ! class_exists('Adtablo_Log') OR ! class_exists('Adtablo_Text'))
			return;

		try
		{
			// Текст в БД СКУД хранится в WIN1251, Adtablo_Log::external() ждёт UTF-8.
			$plate   = Adtablo_Text::from_db((string) $identifier->id);
			$message = Adtablo_Text::from_db((string) $cvs->eventdMess);
			$text    = trim($plate.' '.$message);

			if ($text === '')
				return;

			Adtablo_Log::external($text, (int) $cvs->id_gate);
		}
		catch (Exception $e)
		{
			Log::instance()->add(Log::DEBUG, 'Не удалось записать сообщение табло в журнал AdTablo: :error',
				array(':error' => $e->getMessage()));
		}
	}

	
	/** Фильтр от повторного чтения идентификатора
	@input identifier идентификатор
	@input delay_cvs время, в течении которого определяется повторное чтение.
	return true - да, есть повторное чтение
	return false - нет, повторного чтения нет.
	
	*/
	public function reReadVerification($identifier, $delay_cvs)
	{
		 if (Cache::instance()->get('grz_'.$identifier->id))
			   {
					// Данные найдены в кеше, не надо обрабатывать ГРЗ.
					$result=9;
					Log::instance()->add(Log::NOTICE, '240 Повторный прием идентификатора grz :grz в течении менее чем :delay_cvs. Обработка прекращена с кодом :result', 
						array(':grz'=>$identifier->id, ':result'=>$result, ':delay_cvs'=>$delay_cvs)); 
					return true;
			   } else {
				   
				 //  Log::instance()->add(Log::NOTICE, '260 :key Первая отмета. Зафиксирую в мьютексе :name..', array(':key'=>$identifier->id, ':name'=>'grz_'.$identifier->id)); 
					
				   Cache::instance()->set('grz_'.$identifier->id, array('set_grz'=>1, 'key'=>$identifier->id), $delay_cvs);
				   Log::instance()->add(Log::NOTICE, '267 :key входной фильтр от повтора номера. нет мьютекс :name. Значит эту отметка не получали давно. Фиксирую в мьютексе и продолжаю обработку.', array(':key'=>$identifier->id, ':name'=>'grz_'.$identifier->id)); 
				return false;
			   }
		
	}
	
	/** Фильтр проверка: не находится ли ворота во временной блокировке? Это актуально для реверсивных воротпроверка: не находится ли ворота во временной блокировке? Это актуально для реверсивных ворот
	@input cvs Информация о воротах
	
	return true - да, ворота заблокированыворота не заблокированы.
	
	*/
	public function isGateLockoutActive($cvs, $identifier)
	{
		 if (Cache::instance()->get('gateBlock_'.$cvs->id_gate))
			   {
					$result=10;
					// Данные найдены в кеше, не надо обрабатывать ГРЗ.
					Log::instance()->add(Log::NOTICE, '600 :key найден мьютекс :name. Это значит, что ворота находятся во временной блокировке', array(':key'=>$identifier->id, ':name'=>'gateBlock_'.$cvs->id_gate)); 
					Log::instance()->add(Log::NOTICE, '601 Прием идентификатора :key от ворот :id_gate в момент встречного движена в реверсивных воротах. Обработка идентификатора прекращена с кодом :result', array(':key'=>$identifier->id, ':id_gate'=>$cvs->id_gate, ':result'=>$result)); 
					
					
				
					return true;
				
			   } else {
				    Log::instance()->add(Log::NOTICE, '246 :key не найден мьютекс :name. Значит ворота не в режиме блокировки.', array(':key'=>$identifier->id, ':name'=>'gateBlock_'.$cvs->id_gate)); 
					//проверка: а не идут ли тут друг за другом идентификаторы, которые сразу попали в поле антенны?
				return false;
			   }
		
	}
	
	
	
	/**основной блок логики
		*/
		
		public function common($id_value, $id_gate)
		{
			
			$t1=microtime(true);	
			$cvs=new phpCVS($id_gate);
			$identifier=new Identifier($id_value);
			$result = 0;
			Log::instance()->add(Log::NOTICE, '551-0 :key common identifier', array(':key'=>$identifier->id,':data'=>Debug::vars($identifier)));
				
			//готовлю класс для записи события.
			//единые для всех событий данные заполняю заранее.
			$events= new Events();
			$events->grz=$identifier->id;
			$events->id_gate=$cvs->id_gate;
			$events->is_enter=$cvs->isEnter;
			if(!is_null($identifier->id_garage)) $events->id_garage=$identifier->id_garage;//номер гаража
			
	
					
	//Фильтр от повторного чтения идентификатора в течении времени, указанного в Setting::get('delay_cvs', 120) (или 120 секунд
			if($this->reReadVerification($identifier, Setting::get('delay_cvs', 120))) $result=9;
			  
			 
	//фильтр проверка: не находится ли ворота во временной блокировке? Это актуально для реверсивных ворот
			   //в это время любые данные UHF и ГРЗ игнорируются.
			if($this->isGateLockoutActive($cvs, $identifier)) $result=10;
			  
					  
			 // $_data=$this->getMutexIdentifier('gate_'.$cvs->id_gate); //получил номер ПРЕДЫДУЩЕГО обработанного UHF, на КОТОРЫЙ УЖЕ ИМЕЕТСЯ РАЗРЕШЕНИЕ
			  $_data=$this->getMutex('dev_'.$cvs->id_dev); //получил номер ПРЕДЫДУЩЕГО обработанного UHF, на КОТОРЫЙ УЖЕ ИМЕЕТСЯ РАЗРЕШЕНИЕ
			  /* формат мьютекса $_data=array(
							'key'=>$identifier->id,
							'id_pep'=>$identifier->id_pep,
							'id_garage'=>$identifier->id_garage,
							'id_gate'=>$cvs->id_gate,
							'isEnter'=>$cvs->isEnter,
							'isEnter'=>$cvs->isEnter,
							'id_dev'=>$cvs->id_dev,
							); */
			//Log::instance()->add(Log::NOTICE, '751 :_data :data', array(':data'=>Debug::vars($_data)));
			
			//if(Arr::get($_data, 'id_gate') == $cvs->id_gate)//если проезд через те же ворота...
			if(Arr::get($_data, 'id_dev') == $cvs->id_dev)//если проезд через ту же точку проезда. Несколько ворот могут быть "привязаны" к одной точке проезда (Например, ГРЗ - одии gate, UHF - другой gate))
			{
				 
				//если попали сюда - значит, это "паровозик": попытка проезд в то время, пока ворота открыты от предыдущего проезда.
				//из "паровозика" можно выйти в случаях:
				// - если номер принадлежит ранее проехавшему id_pep (т.е. прочитан второй идентификатор проезждающей машины
				// - если гараж принадлежит ранее проехавшему автомобилю
				// - если номер не валиден либо не имеет право на проезд 12.08.2025 г.
				
		
				 $result=Events::ANALYSERBUSY;//код 7 - процесс занят
				 
								
					if(Arr::get($_data, 'key') == $identifier->id)//если номера совпадают...
					{
						//получен повторно идентификатор. Этого быть не должно, т.к. повтор фильтруется на входе.
						
					}
					
					if((Arr::get($_data, 'key') != $identifier->id) and (Arr::get($_data, 'id_pep') == $identifier->id_pep))// идентификаторы разные, но владелец один и тот же
					{
						//номер другой, но владелец тот же самый. вот тут надо прекращать обработку.
						$result=11;
				
						 Log::instance()->add(Log::NOTICE, '651 :key номер другой, но владелец :id_pep тот же. Завершаю обработку exit;', array(':key'=>$identifier->id, ':id_pep'=>$identifier->id_pep));
			//			exit;
					}
					
					if((Arr::get($_data, 'id_garage') == $identifier->id_garage))
					{
						
						//Едет еще кто-то из того же гаража. Не обрабатывать!!!
						$result=8;
				
						$events->addEventRow();
					 Log::instance()->add(Log::NOTICE, '664 :key номер другой, но гараж :id_garage тот же. Завершаю обработку exit;', array(':key'=>$identifier->id,':id_garage'=>$identifier->id_garage));

			//			exit;
					}
					
					
			}		
			

				
					Log::instance()->add(Log::NOTICE, '274 :key start mainAnalysis.', array(':key'=>$identifier->id));
					//============== Главное! анализ!!! ==============================	
//если не сработали фильтры, то начинаю анализ разрешений					
			if($result == 0)	$result=Model::factory('cvss')->mainAnalysis($identifier,  $cvs);
					//===================================================================
						Log::instance()->add(Log::NOTICE, '292 :key gate :gate garage :garage stop mainAnalysis с результатом :result.', array(':key'=>$identifier->id, ':result'=> $result, ':gate'=>$cvs->id_gate, ':garage'=>$identifier->id_garage));
				   
			 //  }
			   

			
			$cvs->code_validation=$result;//передаю в модель результат валидации
			$cvs->getMessForEvent($result);//формирую текстовое сообщение для табло
			//Log::instance()->add(Log::DEBUG, '817 '.Debug::vars($cvs));
			//сохраняю идентификатора в кеше для защиты от повторной обработки
					
			
			//делаю набор условий для последующей обработки. Если результат 50 (можно проезжать), то жду 30 секунд.
	
				switch($result){
					case 15://проезд разрешен
					case 18://проезд разрешен
					case 50://проезд разрешен. Сохраняю данные в мьютексе
						$_data=array(
							'key'=>$identifier->id,
							'id_pep'=>$identifier->id_pep,
							'id_gate'=>$cvs->id_gate,
							'isEnter'=>$cvs->isEnter,
							'id_garage'=>$identifier->id_garage,
							'id_dev'=>$cvs->id_dev,
							);
						$this->setMutex('gate_'.$cvs->id_gate, $_data, Setting::get('delay_cvs', 20) ); //если проезд разрешен, то фиксирую этот ГРЗ в мьютексе.
			//ворота могут иметь два и более гейта. Объединяет их только id_dev, через который происходит управление приводами ворот.
			//значит, в случае разрешения на проезд надо показать, что ворота заняты, ожидают проезд 
						$this->setMutex('dev_'.$cvs->id_dev, $_data, Setting::get('delay_cvs', 20) );
						Log::instance()->add(Log::NOTICE, '853-0');		
					break;
					case 15://проезд запрещен...
					case 16:
					case 17:
					//case 18:
					case 24:
					case 81:
					break;
					default:
						Log::instance()->add(Log::NOTICE, '853-1');		
		
					break;
				}
				
				if($identifier->id_garage){
					//есть гараж
					
					Log::instance()->add(Log::DEBUG, '860-0 Есть гараж!');
					switch($result){
						
						case 9:
							$events->comment = 'Повторное чтение идентификатора';
						break;
						/* case 25:
							$events->comment = 'Подсчет отключен';
						break; */
						
						case 65:
						
							$events->comment = 'Чужие ворота.';
						break;
						default:
												//вывод пояснений
							//Log::instance()->add(Log::DEBUG, '858-0 '.Debug::vars($cvs));			
							//Log::instance()->add(Log::DEBUG, '858-1 '.Debug::vars($identifier));			
					
							$_mmList=Garage::getListMMOnPlace($cvs->id_gate, $identifier->id_garage);
							$_keyList=Garage::getListIdentifierOnGarage($cvs->id_gate, $identifier->id_garage);
							
							//Log::instance()->add(Log::NOTICE, '860-0 '.Debug::vars($_mmList));
							//Log::instance()->add(Log::NOTICE, '860-1 '.Debug::vars($_keyList));
							//Log::instance()->add(Log::NOTICE, '860-2 '.implode(",", $_keyList));
							
							$vacant=count($_mmList) - count($_keyList);
							$mess=__('Мест :count, свободно :vacant', array(':count'=>count($_mmList), ':vacant'=>$vacant));
										//Log::instance()->add(Log::DEBUG, '712-0 '.Debug::vars($_keyList));
										//$events->comment='Внутри '.$_keyList;
										if (empty($_keyList)) {
											$events->comment = 'Гараж свободен<br>'.$mess;
										} else {
											$events->comment = 'Внутри ' . implode(",", $_keyList).'<br>'.$mess;
										}
		
						break;
					}
					

							
				} else {
					//нет гаража
					Log::instance()->add(Log::DEBUG, '860-1 Нет гаража!');
					switch($result){
						case 9:
							$events->comment = 'Повторное чтение идентификатора';
						break;
						case 6:
						case 50:
							$events->comment = 'Гаража нет, проезд по категории доступа.';
						break;
						case 65:
						
							$events->comment = 'Гаража нет, разрешения нет.';
						break;
						default:
							$events->comment = 'Mess 890';	
		
						break;
					}
				}

//=========== запись события в журнал

				
		//$events= new Events();
		$events->eventCode=$cvs->code_validation;
		//$events->grz=$identifier->id;
		//$events->id_gate=$cvs->id_gate;
		$events->addEventRow();
		Log::instance()->add(Log::NOTICE, '342 :key save events code=:code , grz=:grz, gate=:gate', array(':key'=>$identifier->id, ':code'=>$events->eventCode, ':grz'=>$events->grz, ':gate'=>$events->id_gate));
		
//============== управление воротами ========================================			
			//перехожу к управлению воротами
	
	Model::factory('cvss')->gateControl($identifier, $cvs);
		Log::instance()->add(Log::NOTICE, "335 :key Stop gate=:gate, code_validation=:code, total_time=:tt", array(
			':key'=>$identifier->id, 
			':gate'=>$cvs->id_gate, 
			':code'=>$cvs->code_validation,
			':tt'=>number_format((microtime(1) - $t1), 3)
			));	
		//echo Debug::vars('419 обработку ГРЗ завершил.');exit;
		Log::instance()->add(Log::NOTICE, '337 end debug :id :data', array(':data'=>number_format((microtime(1) - $t1), 3), ':id'=>$identifier->id));
		return;
			
		}
		
		
		
		/**чтение значения  мьютекса
		* возвращает значение указанного мьютекса
		*
		*/
		public function getMutex($name)
		{
			// Log::instance()->add(Log::NOTICE, '1127 mutex_'. $id_gate);	
			// Log::instance()->add(Log::NOTICE, '1128 mutex_'. $id_gate.' '. Cache::instance()->get('mutex_'. $id_gate));	
			return unserialize (Cache::instance()->get($name));
			
		}
		
		/**чтение мьютекса: свободен или занят
		* TRUE - значит, свободен.
		* FALSE  занят
		*
		*/
		public function isMutexFree($name)
		{
			if(Cache::instance()->get($name)) return false; //ресурс свободен, можно его использовать.
			return true;
			
		}
		
		
		
		/**Установка (захват) мьютекса
		*@input name - имя мьютекса
		*@input data - массив,который запишется в кеш. массив будет сериализован
		*@input delay - время жизни мьютекса (кеша)
		*
		*/
		//public function setMutexIdentifier($id_gate, $identifier)
		public function setMutex($name, $data, $delay)
		{
			//Log::instance()->add(Log::DEBUG, 'Line 982-1 мьютекс установлен '. Debug::vars($name));
			//Log::instance()->add(Log::DEBUG, 'Line 982-2 мьютекс установлен '. Debug::vars($data));
			//Log::instance()->add(Log::DEBUG, 'Line 982-3 мьютекс установлен '. Debug::vars($delay));
			Log::instance()->add(Log::DEBUG, 'Line 982-4 мьютекс установлен '.$name);

			if (Cache::instance()->get($name))//если true, значит он уже обрабатывается. Обработка полученного идентификатора надо прекращать.
			{
				Log::instance()->add(Log::DEBUG, 'Line 986-0  мьютекс  уже установлен '. $name);
				return true;
			} else {
				Cache::instance()->delete($name);
				//Cache::instance()->set($name, serialize($data), Setting::get('delay_cvs', 20));
				Cache::instance()->set($name, serialize($data), $delay);
				return false;
				Log::instance()->add(Log::DEBUG, 'Line 986-1 мьютекс установлен '. $name);
				
			}
			
		}
		
		/** освобождение (удаление) мьютекса
		*@input name - имя мьютекса
		*/
		
		public function resetMutex($name)
		{
			Log::instance()->add(Log::DEBUG, 'Line 1008-2 мьютекс удаление  '. $name);
			//Удаление не требуется, т.к. кеш имеет срок жизни
			Cache::instance()->delete($name);
			
		}
		
		/**расчет времени. К текущему времени прибавляется указанное количество секунд и возвращается значение в текстововм формате.
		*/
		
		public function calcTime($delay)
		{
			return date('H:i:s', (time() + $delay));
			
		}
		
		
		/**30.08.2025 обработка сигнала от петли индуктивности
		*/
		
		public function loophandler($id_gate)
		{
			/* $events= new Events();
			$events->grz=null;
			$events->id_gate=$id_gate;
			$events->is_enter=null;
			 $events->eventCode=$result;
			$events->addEventRow(); */
			
		}
	
	
		
	/**20.10.2025 получить список ворот и их id
		*/
		
		public function getGatesList($user=null)
		{
				
		$sql='select hlp.name , hlp.id from hl_param hlp';
		$result=array();
		try
			{
				$query = DB::query(Database::SELECT, $sql)
				->execute(Database::instance('fb'))
				->as_array();
				
				foreach($query as $key=>$value){
					$result[$key]['name']= iconv('cp1251','UTF-8',$value['NAME']);
					$result[$key]['id']= $value['ID'];
					
				}
				return $result;
				
			} catch (Exception $e) {
				Log::instance()->add(Log::DEBUG, 'Line 858 '. $e->getMessage());
				return;
							
			}
			
		}
}
