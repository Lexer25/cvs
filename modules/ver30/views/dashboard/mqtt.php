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
<div class="card mb-2">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-1 py-1 px-2">
		<h2 class="small fw-semibold mb-0">MQTT</h2>
		<span class="font-monospace small text-body-secondary text-truncate d-inline-block mw-100" title="<?php echo HTML::chars($mqtt_path); ?>"><?php echo HTML::chars($mqtt_path); ?></span>
	</div>
	<div class="table-responsive">
		<table class="table table-sm table-hover align-middle small mb-0">
			<thead>
			<tr>
				<th scope="col">Параметр</th>
				<th scope="col">Значение</th>
				<th scope="col">Описание</th>
			</tr>
			</thead>
			<tbody>
			<?php foreach ($params as $key => $note): ?>
				<tr>
					<td class="text-nowrap"><?php echo HTML::chars($key); ?></td>
					<td class="fw-semibold"><?php echo HTML::chars(Arr::get($values, $key, '—')); ?></td>
					<td class="small text-body-secondary"><?php echo $note; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
