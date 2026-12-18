<?php defined('SYSPATH') or die('No direct script access.'); ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>CVS — панель управления</title>
<?php echo View::factory('dashboard/style')->render(); ?>
</head>
<body class="bg-body-tertiary">

<div class="container-xl py-2">
	<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
		<div class="d-flex flex-wrap align-items-baseline gap-2">
			<h1 class="h5 mb-0">Модуль интеграции CVS и СКУД Артонит Сити</h1>
			<span class="small text-body-secondary">www.artsec.ru · 2022–<?php echo HTML::chars($year); ?> · Ver:<?php echo HTML::chars($version); ?></span>
		</div>
		<div class="d-flex flex-wrap gap-1 ms-auto">
			<?php echo HTML::anchor('dashboard/debug', 'Отладка и тестирование', array('class' => 'btn btn-sm btn-outline-secondary')); ?>
			<?php echo HTML::anchor('guide', 'guide', array('class' => 'btn btn-sm btn-outline-secondary')); ?>
			<?php echo HTML::anchor('adtablo', 'менеджер рекламы AdTablo', array('class' => 'btn btn-sm btn-outline-secondary')); ?>
		</div>
	</div>

	<div class="card mb-2">
		<div class="card-header py-1 px-2">
			<h2 class="small fw-semibold mb-0">Тестирование и режимы работы</h2>
		</div>
		<div class="card-body p-2">
			<div class="row row-cols-1 row-cols-md-3 g-2">
				<div class="col">
					<h3 class="small text-uppercase text-body-secondary fw-semibold mb-1">Тестирование</h3>
					<p class="small mb-2">Для имитации проезда идентификаторов необходимо и достаточно запустить файл
						<code>C:\xampp\htdocs\cvs\modules\ver30\classes\Task\test_garage_3.bat</code></p>
					<p class="small mb-0">На рабочем месте охраны <code>https://localhost/parkresident/index.php/rmo</code> наблюдать появление события.</p>
				</div>
				<div class="col">
					<h3 class="small text-uppercase text-body-secondary fw-semibold mb-1">Режимы работы интегратора CVS</h3>
					<p class="small mb-2"><strong>testMode</strong> — проезд разрешен по любому идентификатору, даже если его нет в базе данных. Этот режим следует использовать при отладке и пуско-наладке.</p>
					<p class="small mb-0"><strong>debugMode</strong> — в этом режиме команды на контроллеры и табло не передаются. Этот режим следует использовать при отладке и пуско-наладке при отключенном оборудовании.</p>
				</div>
				<div class="col">
					<h3 class="small text-uppercase text-body-secondary fw-semibold mb-1">Внимание!</h3>
					<p class="small mb-0 text-danger fw-semibold">Если на Рабочем месте охраны в колонке comment указано debug_ON, то изменить настройку debug в файле
						<code>C:\xampp\htdocs\cvs\modules\ver30\config\config.php</code>.</p>
				</div>
			</div>
		</div>
	</div>

	<div class="card mb-2">
		<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-1 py-1 px-2">
			<h2 class="small fw-semibold mb-0">Общие настройки</h2>
			<span class="font-monospace small text-body-secondary text-truncate d-inline-block mw-100" title="<?php echo HTML::chars($config_path); ?>"><?php echo HTML::chars($config_path); ?></span>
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
				<tr>
					<td class="text-nowrap">testMode</td>
					<td class="fw-semibold text-nowrap"><?php echo $testMode ? 'true' : 'false'; ?></td>
					<td class="small text-body-secondary">true — проезд разрешен по любому идентификатору<br>false — рабочий режим.</td>
				</tr>
				<tr>
					<td class="text-nowrap">debug</td>
					<td class="fw-semibold text-nowrap"><?php echo $debug ? 'true' : 'false'; ?></td>
					<td class="small text-body-secondary">true — команды на контроллеры и табло не подаются<br>false — рабочий режим.</td>
				</tr>
				<tr>
					<td class="text-nowrap">reverseGate</td>
					<td class="fw-semibold text-nowrap"><?php echo HTML::chars($reverseGateStr); ?></td>
					<td class="small text-body-secondary">id ворот, работающих в реверсном режиме (и на въезд, и на выезд).<br>Если gate находится в этом списке, то щелкнут оба реле</td>
				</tr>
				</tbody>
			</table>
		</div>
	</div>

	<?php echo View::factory('dashboard/db', array('info' => $db_info, 'check' => $db_check, 'short' => $short))->render(); ?>

	<?php echo View::factory('dashboard/mqtt', array('values' => $mqtt_values, 'mqtt_path' => $mqtt_path))->render(); ?>

	<div class="card mb-2">
		<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-1 py-1 px-2">
			<h2 class="small fw-semibold mb-0">Проверка связи</h2>
			<span class="small text-body-secondary">POST-запросы выполняются из браузера</span>
		</div>
		<div class="card-body p-2">
			<div class="row row-cols-1 row-cols-lg-2 g-2">
				<div class="col">
					<div class="d-flex flex-column gap-1">
						<div class="d-flex flex-wrap align-items-center gap-2">
							<button id="btnTestCvs" class="btn btn-sm btn-primary" type="button">Тест CVS</button>
							<span class="small text-body-secondary">отправляет POST на dashboard/exec. При правильной работе ответ 200.</span>
						</div>
						<pre id="testResult" class="cvs-result bg-body-secondary border rounded-2 p-2 small mb-0"></pre>
					</div>
				</div>
				<div class="col">
					<div class="d-flex flex-column gap-1">
						<div class="d-flex flex-wrap align-items-center gap-2">
							<button id="btnTestMqtt" class="btn btn-sm btn-primary" type="button">Тест MQTT</button>
							<span class="small text-body-secondary">проверяет брокера через dashboard/testMqtt</span>
						</div>
						<pre id="testMqttResult" class="cvs-result bg-body-secondary border rounded-2 p-2 small mb-0"></pre>
					</div>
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
		out.classList.remove("text-success", "text-danger");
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
			out.classList.add(d.ok ? "text-success" : "text-danger");
			btn.disabled = false;
		})
		.catch(function (e) {
			out.textContent = "Ошибка: " + e;
			out.classList.add("text-danger");
			btn.disabled = false;
		});
	});
})();
</script>
</body>
</html>
