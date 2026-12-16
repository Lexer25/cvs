<?php defined('SYSPATH') or die('No direct script access.'); ?>
<h3>Модуль интеграции системы распознавания государственных регистрационных знаков CVS и СКУД Артонит Сити.</h3>
<p>
	www.artsec.ru<br>
	2022-<?php echo $year; ?><br>
	Ver:<?php echo HTML::chars($version); ?><br>
	<?php echo HTML::anchor('guide', 'guide'); ?> | <?php echo HTML::anchor('adtablo', 'менеджер рекламы AdTablo'); ?>
</p>

<p>
	<b>Тестирование</b><br>
	Для имитации проезда идентификаторов необходимо и достаточно запусть файл C:\xampp\htdocs\cvs\modules\ver30\classes\Task\test_garage_3.bat<br>
	На рабочем месте охраны https://localhost/parkresident/index.php/rmo наблюдать появление события.<br><br>
	<b>Режимы работы интегратора CVS</b><br>
	testMode - проезд разрешен по любому идентификатору, даже если его нет в базе данных. Этот режим следует использовать при отладке и пуско-наладке.<br>
	debugMode - в этом режиме команды на контроллеры и табло не передаются. Этот режим следует использовать при отладке и пуско-наладке при отключенном оборудовании.<br>
	<b>Внимание!</b><br>Если на Рабочем месте охраны в колонке comment указано debug_ON, то изменить настройку debug в файле C:\xampp\htdocs\cvs\modules\ver30\config\config.php.<br><br>
</p>

<?php echo View::factory('dashboard/db', array('info' => $db_info, 'check' => $db_check, 'short' => $short))->render(); ?>

<p><b>Текущие настройки (C:\xampp\htdocs\cvs\modules\ver30\config\config.php)</b></p>
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;margin-bottom:15px;">
	<tr>
		<th align="left">Параметр</th>
		<th align="left">Значение</th>
		<th align="left">Описание</th>
	</tr>
	<tr>
		<td colspan="3" align="left" style="background:#f2f2f2;"><b>Общие настройки</b> (<?php echo HTML::chars($config_path); ?>)</td>
	</tr>
	<tr>
		<td>testMode</td>
		<td><?php echo $testMode ? 'true' : 'false'; ?></td>
		<td>true - проезд разрешен по любому идентификатору<br>false - рабочий режим.</td>
	</tr>
	<tr>
		<td>debug</td>
		<td><?php echo $debug ? 'true' : 'false'; ?></td>
		<td>true - команды на контроллеры и табло не подаются<br>false - рабочий режим.</td>
	</tr>
	<tr>
		<td>reverseGate</td>
		<td><?php echo HTML::chars($reverseGateStr); ?></td>
		<td>id ворот, работающих в ревресинов режиме (и на въезд, и на выезд).<br>Если gate находится в этом списке, то щелкнут оба реле</td>
	</tr>
</table>

<?php echo View::factory('dashboard/mqtt', array('values' => $mqtt_values, 'mqtt_path' => $mqtt_path))->render(); ?>

<p>
	<button id="btnTestCvs" type="button">Тест CVS</button>Кнопка «Тест» — отправляет POST на dashboard/exec. При правильной работе ответ 200.<br>
	<pre id="testResult" style="margin-top:10px;white-space:pre-wrap;"></pre>
	<button id="btnTestMqtt" type="button">Тест MQTT</button>Кнопка «Тест MQTT» — проверяет брокера через dashboard/testMqtt<br>
	<pre id="testMqttResult" style="margin-top:10px;white-space:pre-wrap;"></pre>
	<br>Старт эмулятора: C:\xampp\htdocs\cvs\modules\mptemu\bin\start_mptemu.bat<br>
	Старт SSE: http://127.0.0.1:8080/cvs/eventsse
</p>

<?php
$payload = json_encode(array('plate' => $testPayload));
$exec_url = json_encode(URL::site('dashboard/exec', true));
$mqtt_url = json_encode(URL::site('dashboard/testMqtt', true));
?>
<script>
(function () {
	var url = <?php echo $exec_url; ?>;
	var payload = <?php echo $payload; ?>;

	document.getElementById("btnTestCvs").addEventListener("click", function () {
		var out = document.getElementById("testResult");
		out.textContent = "Отправка POST на " + url + " ...";

		fetch(url, {
			method: "POST",
			headers: { "Content-Type": "application/json" },
			body: JSON.stringify(payload)
		})
		.then(function (r) {
			return r.text().then(function (t) {
				out.textContent = "HTTP " + r.status + " " + r.statusText + "\n\n" + t;
			});
		})
		.catch(function (e) {
			out.textContent = "Ошибка: " + e;
		});
	});
})();
</script>

<script>
(function () {
	var url = <?php echo $mqtt_url; ?>;
	var btn = document.getElementById("btnTestMqtt");
	var out = document.getElementById("testMqttResult");

	function yes(flag) {
		return flag ? "OK" : "нет";
	}

	btn.addEventListener("click", function () {
		btn.disabled = true;
		out.style.color = "";
		out.textContent = "Проверка MQTT: " + url + " ...";

		fetch(url, { method: "POST" })
		.then(function (r) {
			if ( ! r.ok) {
				throw new Error("HTTP " + r.status + " " + r.statusText);
			}
			return r.json();
		})
		.then(function (d) {
			var text = "";
			text += "Брокер: " + d.host + ":" + d.port + "\n";
			text += "TCP-доступность: " + yes(d.probe) + "\n";
			text += "Подключение CONNECT: " + yes(d.connected) + "\n";
			text += "Публикация: " + (d.published ? "OK" : (d.enabled ? "нет" : "отключена (enabled = false)")) + "\n";
			text += "Топик: " + d.topic + "\n";

			if (d.published) {
				text += "Сообщение: " + JSON.stringify(d.payload) + "\n";
			}

			text += "\n" + d.message + "\n";
			text += "Итог: " + (d.ok ? "тест пройден" : "ОШИБКА") + " (" + d.ms + " мс)";

			out.textContent = text;
			out.style.color = d.ok ? "#3c763d" : "#a94442";
			btn.disabled = false;
		})
		.catch(function (e) {
			out.textContent = "Ошибка: " + e;
			out.style.color = "#a94442";
			btn.disabled = false;
		});
	});
})();
</script>
