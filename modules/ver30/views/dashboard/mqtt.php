<?php defined('SYSPATH') or die('No direct script access.'); ?>
<?php
// ключ настройки => описание для таблицы
$params = array(
	'enabled'         => 'true — команды ворот и табло дублируются в MQTT<br>false — публикация в MQTT отключена',
	'host'            => 'адрес брокера MQTT',
	'port'            => 'TCP-порт брокера',
	'username'        => 'логин для подключения к брокеру (— если авторизация не нужна)',
	'password'        => 'пароль для подключения к брокеру (на странице не выводится)',
	'client_id'       => 'базовый client id; к нему добавляется случайный суффикс, чтобы брокер закрывал предыдущую сессию',
	'prefix'          => 'префикс топиков: &lt;prefix&gt;/gate/&lt;id_gate&gt;/controller и &lt;prefix&gt;/gate/&lt;id_gate&gt;/tablo',
	'qos'             => 'уровень качества обслуживания MQTT (0..2)',
	'retain'          => 'true — брокер хранит последнее сообщение в топике<br>false — сообщения не сохраняются',
	'connect_timeout' => 'таймаут предварительной проверки брокера, сек',
	'down_ttl'        => 'пауза после неудачного подключения к брокеру, сек',
);
?>
<div class="cvs-card">
	<div class="cvs-card-head">
		<h2>MQTT</h2>
		<span class="cvs-path" title="<?php echo HTML::chars($mqtt_path); ?>"><?php echo HTML::chars($mqtt_path); ?></span>
	</div>
	<div class="cvs-card-body">
		<table class="cvs-table">
			<tr>
				<th>Параметр</th>
				<th>Значение</th>
				<th>Описание</th>
			</tr>
<?php foreach ($params as $key => $note): ?>
			<tr>
				<td><?php echo HTML::chars($key); ?></td>
				<td class="cvs-val"><?php echo HTML::chars(Arr::get($values, $key, '—')); ?></td>
				<td class="cvs-note"><?php echo $note; ?></td>
			</tr>
<?php endforeach; ?>
		</table>
	</div>
</div>
