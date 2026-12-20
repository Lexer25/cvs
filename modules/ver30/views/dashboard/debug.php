<?php defined('SYSPATH') or die('No direct script access.'); ?>
<?php
// SQL-перевод комплектов (ворота id 2..N) на адреса эмулятора 127.0.0.x
$update_sql = '';
foreach ($aliases as $ip => $alias)
{
	$id = (int) substr($ip, strrpos($ip, '.') + 1);
	$update_sql .= "UPDATE hl_param SET box_ip = '".$ip."', tablo_ip = '".$ip."' WHERE id = ".$id.";\n";
}
$update_sql .= "COMMIT;";
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>CVS — отладка и тестирование</title>
<?php echo View::factory('dashboard/style')->render(); ?>
</head>
<body class="bg-body-tertiary">

<div class="container-xl py-2">
	<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
		<div class="d-flex flex-wrap align-items-baseline gap-2">
			<h1 class="h5 mb-0">Отладка и тестирование</h1>
			<span class="small text-body-secondary">Памятка: как перевести ворота на эмулятор, запустить его и наблюдать результат.</span>
		</div>
		<div class="d-flex flex-wrap gap-1 ms-auto">
			<?php echo HTML::anchor('dashboard', '← На главную', array('class' => 'btn btn-sm btn-outline-secondary')); ?>
		</div>
	</div>

	<?php if ($debug): ?>
		<div class="alert alert-danger py-2 small mb-2" role="alert">
			<strong>Сейчас включён debug = true</strong> — команды на контроллеры и табло не подаются, эмулятор команд не увидит.
			Для проверки через эмулятор установите <code>'debug' =&gt; false</code> в
			<code><?php echo HTML::chars($config_path); ?></code>.
		</div>
	<?php endif; ?>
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
			<h2 class="small fw-semibold mb-0">Порядок действий</h2>
			<span class="small text-body-secondary">обычно достаточно 5–10 минут</span>
		</div>
		<div class="card-body p-2 small">
			<ol class="mb-0 ps-3">
				<li class="mb-2">
					<h3 class="h6 mb-1">Проверьте настройки CVS</h3>
					<p class="mb-2">Файл <code><?php echo HTML::chars($config_path); ?></code>:</p>
					<dl class="row mb-2">
						<dt class="col-sm-3 fw-semibold">testMode</dt>
						<dd class="col-sm-9">
							сейчас <strong><?php echo $testMode ? 'true' : 'false'; ?></strong>.
							Для отладки обычно <code>true</code> — проезд разрешён по любому идентификатору, даже если его нет в базе.
						</dd>
						<dt class="col-sm-3 fw-semibold">debug</dt>
						<dd class="col-sm-9">
							сейчас <strong><?php echo $debug ? 'true' : 'false'; ?></strong>.
							Для эмулятора нужно <code>false</code> — иначе команды воротам и табло не отправляются.
						</dd>
					</dl>
					<p class="small text-body-secondary mb-0">Если на Рабочем месте охраны в колонке comment указано debug_ON, то изменить настройку debug в config.php.</p>
				</li>

				<li class="mb-2">
					<h3 class="h6 mb-1">Сохраните текущие адреса из HL_PARAM</h3>
					<p class="mb-2">Перед правкой выполните запрос и сохраните результат — по нему потом вернёте боевые адреса:</p>
					<pre class="bg-dark text-light rounded-2 p-2 small mb-0">SELECT id, box_ip, tablo_ip FROM hl_param ORDER BY id;</pre>
				</li>

				<li class="mb-2">
					<h3 class="h6 mb-1">Переведите ворота на адреса эмулятора</h3>
					<p class="mb-2">Порт не меняется: клиент всегда ходит на <strong>8000</strong>, поэтому каждый комплект «контроллер + табло» моделируется своим адресом
						<code>127.0.0.x</code>. В Windows весь диапазон <code>127.0.0.0/8</code> уже направлен на loopback —
						добавлять адреса через <code>netsh</code> не нужно.</p>
					<div class="table-responsive mb-2">
						<table class="table table-sm table-hover align-middle small mb-0">
							<thead>
							<tr>
								<th scope="col">ID</th>
								<th scope="col">Комплект</th>
								<th scope="col">ADDR</th>
							</tr>
							</thead>
							<tbody>
							<?php foreach ($aliases as $ip => $alias): ?>
								<tr>
									<td><?php echo (int) substr($ip, strrpos($ip, '.') + 1); ?></td>
									<td><?php echo HTML::chars($alias); ?></td>
									<td class="fw-semibold text-nowrap"><?php echo HTML::chars($ip); ?></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<p class="mb-2">Можно перевести только нужные ворота или все сразу:</p>
					<pre class="bg-dark text-light rounded-2 p-2 small mb-2"><?php echo HTML::chars($update_sql); ?></pre>
					<p class="small text-body-secondary mb-0">У выездных ворот в бою <code>tablo_ip</code> может быть пустым — табло там нет. Для проверки вывода на табло
						адрес эмулятора можно прописать и им.</p>
				</li>

				<li class="mb-2">
					<h3 class="h6 mb-1">Запустите эмулятор</h3>
					<p class="mb-2">Двойной щелчок по файлу (или запуск из консоли):</p>
					<pre class="bg-dark text-light rounded-2 p-2 small mb-2">C:\xampp\htdocs\cvs\modules\mptemu\bin\start_mptemu.bat</pre>
					<p class="mb-2">Альтернативно из папки проекта:</p>
					<pre class="bg-dark text-light rounded-2 p-2 small mb-2">C:\xampp\php\php.exe index.php --task=emulator</pre>
					<p class="mb-2">В консоли должно появиться <code>слушаю tcp://0.0.0.0:8000</code>. Остановка — <strong>Ctrl+C</strong>.</p>
					<p class="small text-body-secondary mb-0">Параметры запуска: <code>--host</code>, <code>--port</code>,
						<code>--reset=1</code> (обнулить состояние перед стартом).</p>
				</li>

				<li class="mb-2">
					<h3 class="h6 mb-1">Откройте наблюдение</h3>
					<div class="mb-2">
						<?php echo HTML::anchor(URL::site('eventsse', true, false), 'Живая панель SSE: '.URL::site('eventsse', true, false)); ?><br>
						<?php echo HTML::anchor(URL::site('mptemu', true, false), 'Панель эмулятора: '.URL::site('mptemu', true, false)); ?><br>
						<?php echo HTML::anchor(URL::site('mptemu/state', true, false), 'Состояние в JSON: '.URL::site('mptemu/state', true, false)); ?>
					</div>
					<dl class="row mb-0">
						<dt class="col-sm-3 fw-semibold">SSE</dt>
						<dd class="col-sm-9">обновляется сама, показывает события и содержимое табло без опроса.</dd>
						<dt class="col-sm-3 fw-semibold">Панель эмулятора</dt>
						<dd class="col-sm-9">счётчики открытий, текст на табло, журнал кадров с hex параметров и ответом; автообновление каждые 3 с (<code>?live=0</code> — выключить).</dd>
						<dt class="col-sm-3 fw-semibold">Лог</dt>
						<dd class="col-sm-9"><code>application/cache/mptemu/commands.log</code> — удобно смотреть через <code>Get-Content -Tail 30</code>.</dd>
					</dl>
				</li>

				<li class="mb-2">
					<h3 class="h6 mb-1">Отправьте тестовое событие</h3>
					<p class="mb-2">На главной странице нажмите <strong>«Тест CVS»</strong> (POST на <code>dashboard/exec</code>) — при правильной работе ответ 200.
						Или запустите имитацию проезда:</p>
					<pre class="bg-dark text-light rounded-2 p-2 small mb-2">C:\xampp\htdocs\cvs\modules\ver30\classes\Task\test_garage_3.bat</pre>
					<p class="mb-0">Результат наблюдайте на панели эмулятора/SSE, а на рабочем месте охраны —
						<code>https://localhost/parkresident/index.php/rmo</code> — должно появиться событие проезда.</p>
				</li>

				<li class="mb-2">
					<h3 class="h6 mb-1">Проверьте реакцию и сценарии</h3>
					<p class="mb-2">В панели эмулятора видны строки <code>OPEN DOOR N</code> (команда воротам) и
						<code>TABLO &lt;координата&gt; «текст»</code> (вывод на табло). Каждое соединение клиента открывает новый TCP-коннект —
						на проезд обычно 1 подключение на ворота и по одному на каждую команду табло.</p>
					<p class="mb-2">В разделе «Режим имитации» панели можно включить проверку сбоев:</p>
					<dl class="row mb-2">
						<dt class="col-sm-3 fw-semibold">задержка, мс</dt>
						<dd class="col-sm-9">реакция клиента на медленный ответ;</dd>
						<dt class="col-sm-3 fw-semibold">код ответа 1..4</dt>
						<dd class="col-sm-9">ветка <code>if($mpt-&gt;result == 'Err')</code> в gateControl;</dd>
						<dt class="col-sm-3 fw-semibold">не отвечать</dt>
						<dd class="col-sm-9">зависание на таймауте SO_RCVTIMEO;</dd>
						<dt class="col-sm-3 fw-semibold">портить BCC</dt>
						<dd class="col-sm-9">проверка контрольной суммы в checkAnswer();</dd>
						<dt class="col-sm-3 fw-semibold">рвать соединение</dt>
						<dd class="col-sm-9">сценарий 'err'.</dd>
					</dl>
					<p class="small text-body-secondary mb-0">Режим действует на следующие принятые кадры, перезапуск не нужен. Задержка блокирует цикл сервера целиком.</p>
				</li>

				<li>
					<h3 class="h6 mb-1">Верните боевые настройки</h3>
					<p class="mb-0">После отладки пропишите в <code>hl_param.box_ip</code> и <code>tablo_ip</code> адреса из сохранённого
						ранее <code>SELECT</code>, остановите эмулятор (Ctrl+C) и верните значения <code>testMode</code> /
						<code>debug</code> в config.php.</p>
				</li>
			</ol>
		</div>
	</div>

	<div class="small text-body-secondary">Подробности: <code>modules/mptemu/README.md</code> и <code>modules/eventsse/README.md</code>.</div>
</div>

</body>
</html>
