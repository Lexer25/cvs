<?php defined('SYSPATH') or die('No direct script access.'); ?>
<?php echo View::factory('dashboard/style')->render(); ?>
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
<div class="cvs-page">
	<div class="cvs-head">
		<div>
			<h1>Отладка и тестирование</h1>
			<div class="cvs-sub">Памятка: как перевести ворота на эмулятор, запустить его и наблюдать результат.</div>
		</div>
		<div class="cvs-badges">
			<span class="cvs-badge info"><?php echo HTML::anchor('dashboard', '← На главную'); ?></span>
		</div>
	</div>

	<?php if ($debug): ?>
		<div class="cvs-callout err">
			<b>Сейчас включён debug = true</b> — команды на контроллеры и табло не подаются, эмулятор команд не увидит.
			Для проверки через эмулятор установите <span class="cvs-mono">'debug' =&gt; false</span> в
			<span class="cvs-mono"><?php echo HTML::chars($config_path); ?></span>.
		</div>
	<?php endif; ?>

	<div class="cvs-card">
		<div class="cvs-card-head">
			<h2>Порядок действий</h2>
			<span class="cvs-hint">обычно достаточно 5–10 минут</span>
		</div>
		<div class="cvs-card-body">
			<ol class="cvs-steps">
				<li>
					<h3>Проверьте настройки CVS</h3>
					<p>Файл <span class="cvs-mono"><?php echo HTML::chars($config_path); ?></span>:</p>
					<div class="cvs-kv">
						<b>testMode</b>
						<span>
							сейчас <b><?php echo $testMode ? 'true' : 'false'; ?></b>.
							Для отладки обычно <span class="cvs-mono">true</span> — проезд разрешён по любому идентификатору, даже если его нет в базе.
						</span>
						<b>debug</b>
						<span>
							сейчас <b><?php echo $debug ? 'true' : 'false'; ?></b>.
							Для эмулятора нужно <span class="cvs-mono">false</span> — иначе команды воротам и табло не отправляются.
						</span>
					</div>
					<p class="cvs-hint">Если на Рабочем месте охраны в колонке comment указано debug_ON, то изменить настройку debug в config.php.</p>
				</li>

				<li>
					<h3>Сохраните текущие адреса из HL_PARAM</h3>
					<p>Перед правкой выполните запрос и сохраните результат — по нему потом вернёте боевые адреса:</p>
					<code class="cvs-code">SELECT id, box_ip, tablo_ip FROM hl_param ORDER BY id;</code>
				</li>

				<li>
					<h3>Переведите ворота на адреса эмулятора</h3>
					<p>Порт не меняется: клиент всегда ходит на <b>8000</b>, поэтому каждый комплект «контроллер + табло» моделируется своим адресом
						<span class="cvs-mono">127.0.0.x</span>. В Windows весь диапазон <span class="cvs-mono">127.0.0.0/8</span> уже направлен на loopback —
						добавлять адреса через <span class="cvs-mono">netsh</span> не нужно.</p>
					<table class="cvs-table">
						<tr>
							<th>ID</th>
							<th>Комплект</th>
							<th>ADDR</th>
						</tr>
						<?php foreach ($aliases as $ip => $alias): ?>
							<tr>
								<td><?php echo (int) substr($ip, strrpos($ip, '.') + 1); ?></td>
								<td><?php echo HTML::chars($alias); ?></td>
								<td class="cvs-val"><?php echo HTML::chars($ip); ?></td>
							</tr>
						<?php endforeach; ?>
					</table>
					<p style="margin-top:6px">Можно перевести только нужные ворота или все сразу:</p>
					<code class="cvs-code"><?php echo HTML::chars($update_sql); ?></code>
					<p class="cvs-hint">У выездных ворот в бою <span class="cvs-mono">tablo_ip</span> может быть пустым — табло там нет. Для проверки вывода на табло
						адрес эмулятора можно прописать и им.</p>
				</li>

				<li>
					<h3>Запустите эмулятор</h3>
					<p>Двойной щелчок по файлу (или запуск из консоли):</p>
					<code class="cvs-code">C:\xampp\htdocs\cvs\modules\mptemu\bin\start_mptemu.bat</code>
					<p style="margin-top:6px">Альтернативно из папки проекта:</p>
					<code class="cvs-code">C:\xampp\php\php.exe index.php --task=emulator</code>
					<p>В консоли должно появиться <span class="cvs-mono">слушаю tcp://0.0.0.0:8000</span>. Остановка — <b>Ctrl+C</b>.</p>
					<p class="cvs-hint">Параметры запуска: <span class="cvs-mono">--host</span>, <span class="cvs-mono">--port</span>,
						<span class="cvs-mono">--reset=1</span> (обнулить состояние перед стартом).</p>
				</li>

				<li>
					<h3>Откройте наблюдение</h3>
					<p class="cvs-links">
						<?php echo HTML::anchor(URL::site('eventsse', true, false), 'Живая панель SSE: '.URL::site('eventsse', true, false)); ?><br>
						<?php echo HTML::anchor(URL::site('mptemu', true, false), 'Панель эмулятора: '.URL::site('mptemu', true, false)); ?><br>
						<?php echo HTML::anchor(URL::site('mptemu/state', true, false), 'Состояние в JSON: '.URL::site('mptemu/state', true, false)); ?>
					</p>
					<div class="cvs-kv">
						<b>SSE</b>
						<span>обновляется сама, показывает события и содержимое табло без опроса.</span>
						<b>Панель эмулятора</b>
						<span>счётчики открытий, текст на табло, журнал кадров с hex параметров и ответом; автообновление каждые 3 с (<span class="cvs-mono">?live=0</span> — выключить).</span>
						<b>Лог</b>
						<span><span class="cvs-mono">application/cache/mptemu/commands.log</span> — удобно смотреть через <span class="cvs-mono">Get-Content -Tail 30</span>.</span>
					</div>
				</li>

				<li>
					<h3>Отправьте тестовое событие</h3>
					<p>На главной странице нажмите <b>«Тест CVS»</b> (POST на <span class="cvs-mono">dashboard/exec</span>) — при правильной работе ответ 200.
						Или запустите имитацию проезда:</p>
					<code class="cvs-code">C:\xampp\htdocs\cvs\modules\ver30\classes\Task\test_garage_3.bat</code>
					<p>Результат наблюдайте на панели эмулятора/SSE, а на рабочем месте охраны —
						<span class="cvs-mono">https://localhost/parkresident/index.php/rmo</span> — должно появиться событие проезда.</p>
				</li>

				<li>
					<h3>Проверьте реакцию и сценарии</h3>
					<p>В панели эмулятора видны строки <span class="cvs-mono">OPEN DOOR N</span> (команда воротам) и
						<span class="cvs-mono">TABLO &lt;координата&gt; «текст»</span> (вывод на табло). Каждое соединение клиента открывает новый TCP-коннект —
						на проезд обычно 1 подключение на ворота и по одному на каждую команду табло.</p>
					<p>В разделе «Режим имитации» панели можно включить проверку сбоев:</p>
					<div class="cvs-kv">
						<b>задержка, мс</b><span>реакция клиента на медленный ответ;</span>
						<b>код ответа 1..4</b><span>ветка <span class="cvs-mono">if($mpt-&gt;result == 'Err')</span> в gateControl;</span>
						<b>не отвечать</b><span>зависание на таймауте SO_RCVTIMEO;</span>
						<b>портить BCC</b><span>проверка контрольной суммы в checkAnswer();</span>
						<b>рвать соединение</b><span>сценарий 'err'.</span>
					</div>
					<p class="cvs-hint">Режим действует на следующие принятые кадры, перезапуск не нужен. Задержка блокирует цикл сервера целиком.</p>
				</li>

				<li>
					<h3>Верните боевые настройки</h3>
					<p>После отладки пропишите в <span class="cvs-mono">hl_param.box_ip</span> и <span class="cvs-mono">tablo_ip</span> адреса из сохранённого
						ранее <span class="cvs-mono">SELECT</span>, остановите эмулятор (Ctrl+C) и верните значения <span class="cvs-mono">testMode</span> /
						<span class="cvs-mono">debug</span> в config.php.</p>
				</li>
			</ol>
		</div>
	</div>

	<div class="cvs-hint">Подробности: <span class="cvs-mono">modules/mptemu/README.md</span> и <span class="cvs-mono">modules/eventsse/README.md</span>.</div>
</div>
