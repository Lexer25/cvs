<?php defined('SYSPATH') or die('No direct script access.'); ?>
<?php echo View::factory('dashboard/style')->render(); ?>

<div class="cvs-page">
	<div class="cvs-head">
		<div>
			<h1>Модуль интеграции CVS и СКУД Артонит Сити</h1>
			<div class="cvs-sub">www.artsec.ru · 2022–<?php echo HTML::chars($year); ?> · Ver:<?php echo HTML::chars($version); ?></div>
		</div>
		<div class="cvs-badges">
			<span class="cvs-badge info"><?php echo HTML::anchor('dashboard/debug', 'Отладка и тестирование'); ?></span>
			<span class="cvs-badge info"><?php echo HTML::anchor('guide', 'guide'); ?></span>
			<span class="cvs-badge info"><?php echo HTML::anchor('adtablo', 'менеджер рекламы AdTablo'); ?></span>
		</div>
	</div>

	<div class="cvs-card">
		<div class="cvs-card-head"><h2>Тестирование и режимы работы</h2></div>
		<div class="cvs-card-body">
			<div class="cvs-modes">
				<div>
					<h3>Тестирование</h3>
					<p>Для имитации проезда идентификаторов необходимо и достаточно запустить файл
						<span class="cvs-mono">C:\xampp\htdocs\cvs\modules\ver30\classes\Task\test_garage_3.bat</span></p>
					<p>На рабочем месте охраны <span class="cvs-mono">https://localhost/parkresident/index.php/rmo</span> наблюдать появление события.</p>
				</div>
				<div>
					<h3>Режимы работы интегратора CVS</h3>
					<p><b>testMode</b> — проезд разрешен по любому идентификатору, даже если его нет в базе данных. Этот режим следует использовать при отладке и пуско-наладке.</p>
					<p><b>debugMode</b> — в этом режиме команды на контроллеры и табло не передаются. Этот режим следует использовать при отладке и пуско-наладке при отключенном оборудовании.</p>
				</div>
				<div>
					<h3>Внимание!</h3>
					<p class="cvs-warn">Если на Рабочем месте охраны в колонке comment указано debug_ON, то изменить настройку debug в файле
						<span class="cvs-mono">C:\xampp\htdocs\cvs\modules\ver30\config\config.php</span>.</p>
				</div>
			</div>
		</div>
	</div>

	<div class="cvs-grid">
		<div class="cvs-card">
			<div class="cvs-card-head">
				<h2>Общие настройки</h2>
				<span class="cvs-path" title="<?php echo HTML::chars($config_path); ?>"><?php echo HTML::chars($config_path); ?></span>
			</div>
			<div class="cvs-card-body">
				<table class="cvs-table">
					<tr>
						<th>Параметр</th>
						<th>Значение</th>
						<th>Описание</th>
					</tr>
					<tr>
						<td>testMode</td>
						<td class="cvs-val"><?php echo $testMode ? 'true' : 'false'; ?></td>
						<td class="cvs-note">true — проезд разрешен по любому идентификатору<br>false — рабочий режим.</td>
					</tr>
					<tr>
						<td>debug</td>
						<td class="cvs-val"><?php echo $debug ? 'true' : 'false'; ?></td>
						<td class="cvs-note">true — команды на контроллеры и табло не подаются<br>false — рабочий режим.</td>
					</tr>
					<tr>
						<td>reverseGate</td>
						<td class="cvs-val"><?php echo HTML::chars($reverseGateStr); ?></td>
						<td class="cvs-note">id ворот, работающих в реверсном режиме (и на въезд, и на выезд).<br>Если gate находится в этом списке, то щелкнут оба реле</td>
					</tr>
				</table>
			</div>
		</div>

		<?php echo View::factory('dashboard/db', array('info' => $db_info, 'check' => $db_check, 'short' => $short))->render(); ?>

		<?php echo View::factory('dashboard/mqtt', array('values' => $mqtt_values, 'mqtt_path' => $mqtt_path))->render(); ?>
	</div>

	<div class="cvs-card">
		<div class="cvs-card-head">
			<h2>Проверка связи</h2>
			<span class="cvs-hint">POST-запросы выполняются из браузера</span>
		</div>
		<div class="cvs-card-body">
			<div class="cvs-tests">
				<div class="cvs-test">
					<div>
						<button id="btnTestCvs" class="cvs-btn" type="button">Тест CVS</button>
						<span class="cvs-hint">отправляет POST на dashboard/exec. При правильной работе ответ 200.</span>
					</div>
					<pre id="testResult" class="cvs-pre"></pre>
				</div>
				<div class="cvs-test">
					<div>
						<button id="btnTestMqtt" class="cvs-btn" type="button">Тест MQTT</button>
						<span class="cvs-hint">проверяет брокера через dashboard/testMqtt</span>
					</div>
					<pre id="testMqttResult" class="cvs-pre"></pre>
				</div>
			</div>
		</div>
	</div>

</div>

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
