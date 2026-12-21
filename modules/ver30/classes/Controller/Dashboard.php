<?php defined('SYSPATH') or die('No direct script access.');

//для отладки http://localhost/cvs/index.php/dashboard/exec для ГРЗ
//для отладки http://localhost/cvs/index.php/dashboard/sendMPT для UHF


/**
* @package    dashboard
 * @category   Base
 * @author     Artonit
 * @copyright  (c) 2025 Artonit Team
 * @license    http://artonit/ru 
 
 */
class Controller_Dashboard extends Controller{
//class Controller_Dashboard extends Controller_Template {

   public $template = 'template';
   public $permission = false;
   //K631TX199
   //H497HB150
   
   //007E3AC2
   public $dataGRZ=array (
			'camera' => '1',
			'channel' => 3,
			'count' => 16,
			'dateTime' => '20250429T141918Z',
			'description' =>'---',
			'direction' => 0,
			'groupId' => -1,
			'id' => 624101,
			'image' =>  '/9j/4AAQSkZJRgABAQAAAQABAAD//gALQ1ZTIMDi8u4r/9sAQwAGBAUGBQQGBgUGBwcGCAoQCgoJCQoUDg8MEBcUGBgXFBYWGh0lHxobIxwWFiAsICMmJykqKRkfLTAtKDAlKCko/9sAQwEHBwcKCAoTCgoTKBoWGigoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgo/8QBogAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoLEAACAQMDAgQDBQUEBAAAAX0BAgMABBEFEiExQQYTUWEHInEUMoGRoQgjQrHBFVLR8CQzYnKCCQoWFxgZGiUmJygpKjQ1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4eLj5OXm5+jp6vHy8/T19vf4+foBAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKCxEAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/8AAEQgC0AUAAwEhAAIRAQMRAf/aAAwDAQACEQMRAD8A8zUs7okcckkkjrGiRoXZmY4CgDkkkgYFd5p/hfwv4X0CHUvic1xc6nfqj2mg2d0wlEciqcumI2DqRIGLNsABHLYoAx4/FwaJGk8HeAVcqMr/AGGDg46ZEnP1ro/BcHhDx3eyaVrmm22heIZnC2MuhQPawzRKpkI27nj3jbJnzBypGM9gDK+HOh2H/CY6v4V8&nbsp;&hellip;',
			'inList' => 0,
			'passed' => 1,
			'plate' => 'K631TX199',
			'quality' =>  '555555555000',
			'stayTimeMinutes' => 0,
			'type' => 0,
			'weight' => 0
			);
			
	public $dataUHF=array(
			'key'=>'007E3AC2',
			'ip'=>'192.168.0.100',
			'channel'=>'0'
			);
			
	public $ip_is_test=false;//режим отладки. false -рабочий режим, true - режим ТЕСТ. В этом режиме IP берется из POST запроса
	
	public $ip_test='172.16.101.101';
			
	
	public function before()
	{
			
			parent::before();
			//$session = Session::instance();
		
	}
	
public function action_index()
{
    $cfg = Kohana::$config->load('config');
    $testMode = (bool) $cfg->get('testMode', false);
    $debug    = (bool) $cfg->get('debug', false);
    $reverseGate = $cfg->get('reverseGate', array());

    // reverseGate может быть массивом или строкой — приводим к строке для вывода
    if (is_array($reverseGate)) {
        $reverseGateStr = empty($reverseGate) ? '—' : implode(', ', $reverseGate);
    } else {
        $reverseGateStr = (string) $reverseGate;
    }

    $view = View::factory('dashboard/index', array(
        'year'          => date('Y'),
        'version'       => defined('CVS_VERSION') ? CVS_VERSION : 'unknown',
        'testMode'      => $testMode,
        'debug'         => $debug,
        'reverseGateStr' => $reverseGateStr,
        'config_path'   => $this->_config_path('config'),
        'mqtt_path'     => $this->_config_path('mqtt'),
        'db_info'       => DbInfo::get(),
        'db_check'      => DbInfo::check(),
        'gate_info'     => GateInfo::get(),
        'short'         => function ($text) { return $this->_short($text); },
        'mqtt_values'   => $this->_mqtt_values(),
        'testPayload'   => $this->dataGRZ,
    ));

    $this->response->body($view->render());
}	

	/**
	 * Памятка «Отладка и тестирование»: перевод ворот на эмулятор,
	 * запуск эмулятора и наблюдение за событиями.
	 *
	 * URL: dashboard/debug
	 *
	 * @return  void
	 */
	public function action_debug()
	{
		$cfg = Kohana::$config->load('config');
		$mptemu = Kohana::$config->load('mptemu');

		$view = View::factory('dashboard/debug', array(
			'testMode'    => (bool) $cfg->get('testMode', false),
			'debug'       => (bool) $cfg->get('debug', false),
			'config_path' => $this->_config_path('config'),
			'aliases'     => $mptemu->get('aliases', array()),
		));

		$this->response->body($view->render());
	}

	/**
	 * Тест настроек MQTT — вызывается кнопкой "Тест MQTT" на панели.
	 *
	 * Проверяет TCP-доступность брокера, подключение (CONNECT) и публикует
	 * пробное сообщение в топик <prefix>/dashboard/test. Результат отдается
	 * в JSON, чтобы страница показала, на каком этапе проверка не прошла.
	 *
	 * URL: dashboard/testMqtt
	 *
	 * @return  void
	 */
	public function action_testMqtt()
	{
		$t1 = microtime(TRUE);

		$result = Mqtt_Publisher::instance()->test();

		$result['ms'] = (int) round((microtime(TRUE) - $t1) * 1000);

		$json = json_encode($result);

		if ($json === FALSE)
		{
			// например, в тексте ошибки драйвера/брокера попались не-UTF-8 байты
			$json = json_encode(array(
				'ok'      => FALSE,
				'enabled' => Arr::get($result, 'enabled', FALSE),
				'host'    => Arr::get($result, 'host', ''),
				'port'    => Arr::get($result, 'port', 0),
				'probe'   => Arr::get($result, 'probe', FALSE),
				'connected' => Arr::get($result, 'connected', FALSE),
				'published' => FALSE,
				'topic'   => Arr::get($result, 'topic', ''),
				'payload' => array(),
				'ms'      => $result['ms'],
				'error'   => 'не удалось сериализовать результат теста в JSON',
				'message' => 'не удалось сериализовать результат теста в JSON',
			));
		}

		$this->response
			->headers('Content-Type', 'application/json')
			->body($json);
	}

	/**
	 * Путь к файлу настроек группы конфигурации Kohana.
	 *
	 * Для группы 'config' (как и 'i18n', 'messages') Kohana::find_file()
	 * всегда возвращает массив найденных файлов - они объединяются при
	 * загрузке конфигурации. Для вывода берем последний файл: так как пути
	 * перебираются от system к application, последним оказывается файл
	 * с наибольшим приоритетом.
	 *
	 * @param   string  $group  имя группы ('config', 'mqtt' ...)
	 * @return  string
	 */
	protected function _config_path($group)
	{
		$found = Kohana::find_file('config', $group, 'php');

		if (is_array($found))
		{
			$found = empty($found) ? FALSE : end($found);
		}

		return $found ? $found : 'файл настроек не найден';
	}

	/**
	 * Значения параметров MQTT для таблицы "Текущие настройки".
	 *
	 * Значения читаются из modules/ver30/config/mqtt.php через штатный
	 * механизм конфигурации Kohana (группа 'mqtt') - те же данные, что
	 * использует Mqtt_Publisher. Текст описаний и разметка таблицы - во view.
	 *
	 * @return  array  ключ настройки => значение для вывода
	 */
	protected function _mqtt_values()
	{
		$config = Kohana::$config->load('mqtt');

		$keys = array(
			'enabled',
			'host',
			'port',
			'username',
			'password',
			'client_id',
			'prefix',
			'qos',
			'retain',
			'connect_timeout',
			'down_ttl',
		);

		$values = array();

		foreach ($keys as $key)
		{
			$value = $config->get($key);

			if ($key === 'password')
			{
				// пароль в открытом виде на странице не показываем
				$value = ($value === NULL OR $value === '') ? '—' : '******';
			}
			else
			{
				$value = $this->_config_value($value);
			}

			$values[$key] = $value;
		}

		return $values;
	}

	/**
	 * Привести значение настройки к строке для вывода в таблице.
	 *
	 * @param   mixed   $value
	 * @return  string
	 */
	protected function _config_value($value)
	{
		if ($value === NULL OR $value === '')
			return '—';

		if (is_bool($value))
			return $value ? 'true' : 'false';

		if (is_array($value))
			return empty($value) ? '—' : implode(', ', $value);

		return (string) $value;
	}

	/**
	 * Сократить текст (например, длинное сообщение драйвера) до заданной длины.
	 *
	 * @param   string   $text
	 * @param   integer  $length
	 * @return  string
	 */
	protected function _short($text, $length = 400)
	{
		$text = trim(preg_replace('/\s+/u', ' ', (string) $text));

		if (function_exists('mb_strlen') AND mb_strlen($text, 'UTF-8') > $length)
		{
			$text = mb_substr($text, 0, $length, 'UTF-8').'…';
		}

		return $text;
	}
	
	public function action_sendMPT()
	{
		Log::instance()->add(Log::NOTICE, "/r/n88 start UHF action_sendMPT");
		$t1=microtime(1);
		
		//фиксирую полученные данные из $_OST в лог-файл
			$input_data_0=$_POST;//извлекаю данных из полученного пакета
		if(!Arr::get($input_data_0, 'test'))
		{
			//если в запросе нет поля test, то беру IP адрес из запроса
			$input_data_0['ip']=Request::$client_ip;
		}
		
		
		$input_data = $input_data_0;
		
		Log::instance()->add(Log::NOTICE, '114 MPT получил данные :data', array(':data'=>Debug::vars($input_data)));

		$post=Validation::factory($input_data);
		
		//case 'input'://это сигнал от индуктивной петли. Надо зафиксироват событие
		if(Arr::get($post, 'type') == 'input'){
			
				
				//вызов обработчика сигнала индуктивной петли.
				switch(Arr::get($post, 'pin')){
						case 'INPUT2':
							$ch=0;
						break;
						case 'INPUT3':
							$ch=1;
						break;
					
					
				}
				
				//Log::instance()->add(Log::NOTICE, '109 changeLoop pin :pin ip :ip ch :ch  state :state', array(':ip'=> Arr::get($post, 'ip'), ':ch'=> Arr::get($post, 'pin'), ':state'=> Arr::get($post, 'state'), ':pin'=>$ch));
				
				$id_gate=Model_cvss::getGateFromBoxIp(Arr::get($post, 'ip'), $ch);
				Model::factory('cvss')->loophandler($id_gate);
					switch(Arr::get($post, 'state')){
						case 0:
							$eventCode=Events::LOOP0;
						break;
						case 1:
							$eventCode=Events::LOOP1;
						break;
						
					}
					$events= new Events();
					//$events->grz=null;
					$events->id_gate=$id_gate;
					//$events->is_enter=null;
					$events->eventCode=$eventCode;
			//$events->addEventRow(); 
			//Log::instance()->add(Log::NOTICE, '138 save events loop eventCode :eventCode', array(':eventCode'=> $eventCode));
			//break;
			
			//завершаю обработку 
			//Log::instance()->add(Log::NOTICE, '999-142 stop UHF total_time  :data', array(':data'=>(microtime(true) - $t1)));
			exit;
			
		}
		$post->rule('ch', 'not_empty')//номер канала должен быть 
					->rule('ch', 'digit')
					->rule('ip', 'not_empty')//IP контроллера должен быть
					->rule('ip', 'ip')
					->rule('ip', 'Model_cvss::checkIpIsPresent') 
					->rule('key', 'not_empty')//значение ГРЗ
					->rule('key', 'regex', array(':value', '/^[ABCDEF\d]{3,8}+$/')) // https://regex101.com/ строк буквы АНГЛ алфавита
					
					;
				
		if(!$post->check())
		{
			
			Log::instance()->add(Log::NOTICE, '95 Входные данные UHF не полные '. Debug::vars($post->errors()));//вывод номера в лог-файл
			Log::instance()->add(Log::NOTICE, '131 Обработку UHF прекращаю.');//вывод номера в лог-файл
			//$this->response->status(400);
			return;
		}
		
		//29.08.2025 check loop
		
			$mpt2=new phpMPTtcp(Arr::get($post, 'ip'),8000);
			$mpt2->command='getPortState';
			$mpt2->execute();
			Log::instance()->add(Log::NOTICE, '133 poststate key :key ip :ip ch :ch  state :data', array(':data'=> bin2hex($mpt2->answer), ':ip'=> Arr::get($post, 'ip'), ':key'=> Arr::get($post, 'key'), ':ch'=> Arr::get($post, 'ch')));
		
		
		//формирую основые переменные
		$id_gate=Model_cvss::getGateFromBoxIp(Arr::get($post, 'ip'), Arr::get($post, 'ch'));
		
		$identifier=hexdec(Arr::get($post, 'key'));
		
		Log::instance()->add(Log::NOTICE, '160 :key Получены данные 
				ch = :ch, 
				ip=:ip, 
				key= ":key" (:keyDec), 
				gate :gate, 
				isEnter=:isEnter
				',
					array( 
						':ip'=>Arr::get($post, 'ip'),
						':ch'=>Arr::get($post, 'ch'),
						':key'=>Arr::get($post, 'key'),
						':keyDec'=>hexdec(Arr::get($post, 'key')),
						':gate'=>$id_gate,
						
						)); 
	
						
						
		
		//переход к основной обработке
		
		Model::factory('cvss')->common( $identifier,  $id_gate);
		
		
		
	}
	
	
	
	public function action_exec()
	{
		$t1=microtime(1);
		Log::instance()->add(Log::NOTICE, '/r/n668 start CVS action_exec');
		//Log::instance()->add(Log::NOTICE, '665 debug :data', array(':data'=>(microtime(true) - $t1)));
		$input_data_0=json_decode(file_get_contents('php://input'), true);//извлекаю данных из полученного пакета
			
		$input_data=Arr::get($input_data_0, 'plate');
		//Log::instance()->add(Log::NOTICE, '676 debug :data', array(':data'=>Debug::vars($input_data)));
		
		//Валидация данных: все ли правильно?
		//$post=Validation::factory($input_data);
		
		if (is_array($input_data)) {
				$post = Validation::factory($input_data);
		} else {
			
			Log::instance()->add(Log::NOTICE, '222 Входные данные cvs не являются массивом '. Debug::vars($input_data)); //exit;//вывод номера в лог-файл
			exit;
			
		}
		

		
		$post->rule('id', 'not_empty')//номер события
					->rule('id', 'digit')
					->rule('id', 'Model_cvss::isEventUniq') //событие уникальное, не совпадает с ранее обработанным
					->rule('camera', 'not_empty')//номер видеокамеры
					->rule('camera', 'digit')
					->rule('camera', 'Model_cvss::checkCamIsPresent') 
					->rule('plate', 'not_empty')//значение ГРЗ
					//->rule('plate', 'regex', array(':value', '/^[A-Za-z\d]{3,10}+$/')) // https://regex101.com/ строго буквы АНГЛ алфавита
					->rule('plate', 'regex', array(':value', '/^[A-Za-z\d-]{3,10}$/')) // https://regex101.com/ строго буквы АНГЛ алфавита. ДОбавлен дефис -
					;
		
		if(!$post->check())
		{
			
			Log::instance()->add(Log::NOTICE, '125 Входные данные cvs не полные '. Debug::vars($post->errors())); //exit;//вывод номера в лог-файл
			exit;
		}
		//формирую основные переменные
		$id_gate = Model::factory('mpt')->getIdGateFromCam(Arr::get($input_data, 'camera'));//получил номер ворот

		$identifier=Arr::get($input_data, 'plate');
		Log::instance()->add(Log::NOTICE, '999-240 validate CVS :plate total_time  :data', array(':data'=>(microtime(true) - $t1), ':plate'=>$identifier));
		
		
		$_data=array(':id_gate'=>$id_gate, 
							':cam'=>Arr::get($input_data, 'camera'),
							':cam_darect'=>Arr::get($input_data, 'direction'),
							':grz'=>Arr::get($input_data, 'plate')
							);
		Log::instance()->add(Log::NOTICE, '608 cvs exec получил данные '. Debug::vars($_data)); 
					
		
		//собрал нужные данные и передаю их в модуль управления логикой
		//$this->common( $identifier,  $cvs);
		//Model::factory('cvss')->common( $identifier,  $cvs);
		Model::factory('cvss')->common( $identifier,  $id_gate);
	
		Log::instance()->add(Log::NOTICE, '999-256 stop CVS :plate total_time  :data', array(':data'=>(microtime(true) - $t1), ':plate'=>$identifier));
		
	}
	
	/**20.07.2025 Открытие ворот по http команде
	*
	*
	*/
	public function action_opengate()
	{
		
		
		//$input_data_0=json_decode(file_get_contents('php://input'), true);//извлекаю данных из полученного пакета
		Log::instance()->add(Log::NOTICE, '489 '. Debug::vars($_POST));
		//Log::instance()->add(Log::NOTICE, '490 '. Debug::vars($input_data_0));
		$id_gate=Arr::get($_POST, 'id');
		
				
		//$id_gate=Arr::get($_POST, 'id');
		//$id_gate=Arr::get($input_data_0, 'id');
		
		
		$cvs=new phpCVS($id_gate);// сделал экземпляр, чтобы получить IP, port, и номер канала ch
		
		$mpt=new phpMPTtcp($cvs->box_ip, $cvs->box_port);//создаю экземпляр контроллера МПТ
		$result=$mpt->openGate($cvs->ch);// даю команду открыть ворота. Результат может быть разный: от  подключения к контроллера до ошибки в протоколе.
		
		Mqtt_Publisher::instance()->gate($cvs, 'opendoor', array(
			'mode'   => (int) $cvs->ch,
			'doors'  => array((int) $cvs->ch),
			'source' => 'operator',
			'debug'  => FALSE,
		));

		Log::instance()->add(Log::NOTICE, '499 открыл ворота id=:id ip=:ip port=:port ch=:ch', array(':id'=>$id_gate, ':ip'=>$cvs->box_ip, ':port'=>$cvs->box_port, ':ch'=>$cvs->ch));
		Log::instance()->add(Log::NOTICE, '414 результат выполнения команды открытия ворот :res', array(':res'=>Debug::vars($result)));
		//надо вернуть ответ
		$this->response
            ->headers('Content-Type', 'application/json')
            ->body(json_encode($result));
		
		//послать команду Открыть дверь.
		
	}
		
		
	/**13.10.2025 Открытие ворот по команде от бота
	*
	*
	*/
	public function action_opengateBot()
	{
		
		
		/* //$input_data_0=json_decode(file_get_contents('php://input'), true);//извлекаю данных из полученного пакета
		Log::instance()->add(Log::NOTICE, '489 '. Debug::vars($_POST));
		//Log::instance()->add(Log::NOTICE, '490 '. Debug::vars($input_data_0));
		$id_gate=Arr::get($_POST, 'id'); */
		
		$input_data_0=json_decode(file_get_contents('php://input'), true);//извлекаю данных из полученного пакета
		Log::instance()->add(Log::NOTICE, '225 action_opengate получил '. Debug::vars($_POST));
		//Log::instance()->add(Log::NOTICE, '226 action_opengate получил '. Debug::vars(file_get_contents('php://input'), true));
		Log::instance()->add(Log::NOTICE, '490 -0'. Debug::vars($input_data_0));
		
		//$id_gate=Arr::get($_POST, 'id');
		$id_gate=Arr::get($input_data_0, 'id');
		
		
		
			//$eventCode=Events::LOOP1; $events->eventCode=$result;
			$events= new Events();
			$events->id_gate=$id_gate;
			$events->eventCode=Events::evOpenDoorOperator;
			$events->addEventRow();
					
					
		$cvs=new phpCVS($id_gate);// сделал экземпляр, чтобы получить IP, port, и номер канала ch
		
		$mpt=new phpMPTtcp($cvs->box_ip, $cvs->box_port);//создаю экземпляр контроллера МПТ
		$result=$mpt->openGate($cvs->ch);// даю команду открыть ворота. Результат может быть разный: от  подключения к контроллера до ошибки в протоколе.
		
		Mqtt_Publisher::instance()->gate($cvs, 'opendoor', array(
			'mode'   => (int) $cvs->ch,
			'doors'  => array((int) $cvs->ch),
			'source' => 'bot',
			'debug'  => FALSE,
		));

		Log::instance()->add(Log::NOTICE, '333 команда от бота открыть ворота id=:id ip=:ip port=:port ch=:ch', array(':id'=>$id_gate, ':ip'=>$cvs->box_ip, ':port'=>$cvs->box_port, ':ch'=>$cvs->ch));
		//Log::instance()->add(Log::NOTICE, '334 результат выполнения команды открытия ворот :res', array(':res'=>Debug::vars($result)));
		Log::instance()->add(Log::NOTICE, '335 результат выполнения команды открытия ворот :res', array(':res'=>$result->result));
		if($result->result === 'OK') {
			$events->eventCode=Events::evOpenDoorOperatorOk;
		} else {
			$events->eventCode=Events::evOpenDoorOperatorErr;
		}
		$events->addEventRow();
		
		//надо вернуть ответ
		$this->response
            ->headers('Content-Type', 'application/json')
            ->body(json_encode($result));
		
		//послать команду Открыть дверь.
	}
		
		
		/**20.10.2025 ping pong
	*
	*
	*/
	public function action_checkBot(){
		
		Log::instance()->add(Log::NOTICE, "342 action_checkBot");
		
	}
		
	/**20.10.2025 Получение id и name всех ворот
	*
	*
	*/
	public function action_getGatesList()
	{
		Log::instance()->add(Log::NOTICE, "340 action_getGatesList");
		
		
		$result=Model::factory('cvss')->getGatesList();
		//echo Debug::vars('358', $result);//exit;
		//echo Debug::vars('358', json_encode($result));exit;
		
		$this->response
            ->body(json_encode($result));

	}					
		
	public function after()
    {
      // Cache::instance()->garbage_collect();
    }
		
}
