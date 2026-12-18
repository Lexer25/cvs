<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1>Панель менеджера рекламы</h1>
<p class="sub">
	Сейчас <?php echo date('d.m.Y H:i:s', $server_now); ?>.
	Диспетчер проверяет мьютекс табло и выводит рекламу по расписанию.
</p>

<?php if ($runtime['DryRun']): ?>
	<div class="flash error">
		Включён тестовый режим: команды на табло не отправляются. Отключите его на странице
		<a href="<?php echo URL::site('adtablo/settings'); ?>">Настройки</a> после проверки расписания.
	</div>
<?php endif; ?>

<?php if ( ! $heartbeat): ?>
	<div class="flash error">
		Диспетчер ещё не запускался. Запустите
		<span class="code">modules\adtablo\bin\run_adtablo.bat</span>
		(или задание планировщика, см. README модуля). Без него реклама на табло не выводится.
	</div>
<?php elseif ((int) $heartbeat['age'] > 15): ?>
	<div class="flash error">
		Диспетчер не отвечает <?php echo (int) $heartbeat['age']; ?> с (последний тик
		<?php echo HTML::chars($heartbeat['time']); ?>, PID <?php echo (int) $heartbeat['pid']; ?>).
		Проверьте, запущен ли процесс.
	</div>
<?php endif; ?>

<div class="grid">
	<div class="card">
		<div class="label">Диспетчер</div>
		<div class="value small">
			<?php if ( ! $heartbeat): ?>
				<span class="err">не запущен</span>
			<?php elseif ((int) $heartbeat['age'] > 15): ?>
				<span class="err">нет связи</span>
			<?php else: ?>
				<span class="ok">работает</span>
			<?php endif; ?>
		</div>
		<div class="hint">
			<?php if ($heartbeat): ?>
				PID <?php echo (int) $heartbeat['pid']; ?> · <?php echo (int) $heartbeat['age']; ?> с назад
			<?php else: ?>
				запустите bin\run_adtablo.bat
			<?php endif; ?>
		</div>
	</div>

	<div class="card">
		<div class="label">Реклама</div>
		<div class="value small">
			<?php echo $runtime['Enabled'] ? '<span class="ok">включена</span>' : '<span class="muted">выключена</span>'; ?>
		</div>
		<div class="hint">
			блок <?php echo (int) $runtime['Duration']; ?> с · опрос <?php echo (int) $runtime['CheckInterval']; ?> с
			· мьютекс <?php echo (int) $runtime['TabloBusyTtl']; ?> с
		</div>
	</div>

	<div class="card">
		<div class="label">Тексты</div>
		<div class="value"><?php echo count($messages); ?></div>
		<div class="hint">
			<a href="<?php echo URL::site('adtablo/messages'); ?>">открыть список</a> ·
			задач в расписании: <?php echo count($tasks); ?>
		</div>
	</div>

	<div class="card">
		<div class="label">Активны сейчас</div>
		<div class="value"><?php echo count($active); ?></div>
		<div class="hint">
			<?php if (count($active)): ?>
				задач попадают в текущие дату и время
			<?php elseif ($next_start): ?>
				ближайший старт: <?php echo date('d.m.Y H:i', $next_start); ?>
			<?php else: ?>
				активных задач нет
			<?php endif; ?>
		</div>
	</div>

	<div class="card">
		<div class="label">Журнал сегодня</div>
		<div class="value"><?php echo (int) $today_log; ?></div>
		<div class="hint">
			<a href="<?php echo URL::site('adtablo/log'); ?>">открыть журнал</a>
		</div>
	</div>
</div>

<div class="actions" style="margin:14px 0 0">
	<form class="inline" method="post" action="<?php echo URL::site('adtablo/toggle_enabled'); ?>">
		<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
		<button class="btn <?php echo $runtime['Enabled'] ? 'btn-danger' : 'btn-primary'; ?>" type="submit">
			<?php echo $runtime['Enabled'] ? 'Остановить рекламу' : 'Включить рекламу'; ?>
		</button>
	</form>
	<a class="btn" href="<?php echo URL::site('adtablo/test'); ?>">Проверка вывода</a>
	<a class="btn" href="<?php echo URL::site('adtablo/settings'); ?>">Настройки</a>
	<a class="btn" href="<?php echo URL::site('adtablo/install'); ?>">Установка / SQL</a>
</div>

<div class="panel">
	<div class="panel-head">
		<h2>Состояние табло</h2>
		<span class="muted">обновляется автоматически</span>
	</div>
	<div class="table-wrap">
		<table>
			<thead>
			<tr>
				<th>Табло</th>
				<th>Мьютекс</th>
				<th>Состояние</th>
				<th>Текст на табло</th>
				<th class="nowrap">До смены</th>
				<th class="nowrap">Обновлено</th>
				<th></th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($states)): ?>
				<tr><td colspan="7" class="empty">Табло не найдены: проверьте HL_PARAM и настройку DefaultTablo.</td></tr>
			<?php endif; ?>
			<?php
			$labels = array(
				'shown'    => array('показ', 'ok'),
				'resumed'  => array('показ после CVS', 'ok'),
				'waiting'  => array('показ', 'ok'),
				'busy'     => array('занято CVS', 'warn'),
				'idle'     => array('нет задач', 'info'),
				'disabled' => array('выключено', 'info'),
				'error'    => array('ошибка', 'err'),
				'retry'    => array('повтор', 'warn'),
			);

			foreach ($states as $id => $row):
				$state = $row['state'];
				$label = Arr::get($labels, $state['status'], array($state['status'], 'info'));
				$tablo = $row['tablo'];
			?>
				<tr>
					<td>
						<b>#<?php echo (int) $id; ?></b>
						<?php echo $tablo ? HTML::chars($tablo['NAME']) : '<span class="muted">не найдено</span>'; ?>
						<?php if ($tablo): ?>
							<br><span class="muted mono"><?php echo HTML::chars($tablo['IP']); ?>:<?php echo (int) $tablo['PORT']; ?></span>
						<?php endif; ?>
					</td>
					<td>
						<?php if ($row['mutex']['busy']): ?>
							<span class="badge warn">занято</span>
						<?php else: ?>
							<span class="badge ok">свободно</span>
						<?php endif; ?>
					</td>
					<td>
						<span class="badge <?php echo HTML::chars($label[1]); ?>"><?php echo HTML::chars($label[0]); ?></span>
						<?php if ( ! empty($state['error'])): ?>
							<div class="err" style="font-size:12px;margin-top:3px"><?php echo HTML::chars($state['error']); ?></div>
						<?php endif; ?>
						<?php if ( ! empty($state['note']) AND empty($state['error'])): ?>
							<div class="muted" style="font-size:12px;margin-top:3px"><?php echo HTML::chars($state['note']); ?></div>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( ! empty($state['text_top']) OR ! empty($state['text_bottom'])): ?>
							<div><?php echo HTML::chars($state['text_top']); ?></div>
							<div><?php echo HTML::chars($state['text_bottom']); ?></div>
						<?php elseif ($state['text'] !== ''): ?>
							<?php echo HTML::chars($state['text']); ?>
						<?php else: ?>
							<span class="muted">—</span>
						<?php endif; ?>
					</td>
					<td class="num">
						<?php
						if ($state['ends_at'] > $server_now)
						{
							echo Adtablo_Text::duration($state['ends_at'] - $server_now);
						}
						else
						{
							echo '<span class="muted">—</span>';
						}
						?>
					</td>
					<td class="nowrap muted">
						<?php echo $state['updated_at'] ? date('H:i:s', $state['updated_at']) : '—'; ?>
					</td>
					<td>
						<?php if ($row['mutex']['busy']): ?>
							<form class="inline" method="post" action="<?php echo URL::site('adtablo/mutex_clear'); ?>"
								  onsubmit="return confirm('Снять мьютекс табло #<?php echo (int) $id; ?>? Если CVS сейчас выводит сообщение, оно может быть перебито рекламой.');">
								<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
								<input type="hidden" name="id_tablo" value="<?php echo (int) $id; ?>">
								<button class="btn btn-sm btn-danger" type="submit">Снять мьютекс</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<div class="panel">
	<div class="panel-head">
		<h2>Активные задачи расписания</h2>
		<a class="btn btn-sm" href="<?php echo URL::site('adtablo/tasks'); ?>">Все задачи</a>
	</div>
	<div class="table-wrap">
		<table>
			<thead>
			<tr>
				<th>ID</th>
				<th>Текст</th>
				<th>Табло</th>
				<th>Даты</th>
				<th>Время</th>
				<th class="num">Показ, с</th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($active)): ?>
				<tr>
					<td colspan="6" class="empty">
						Сейчас нет активных задач.
						<?php if ($next_start): ?>
							<br>Ближайший старт: <b><?php echo date('d.m.Y H:i', $next_start); ?></b>.
						<?php endif; ?>
					</td>
				</tr>
			<?php endif; ?>
			<?php foreach ($active as $task): ?>
				<tr>
					<td class="mono">#<?php echo (int) $task['ID']; ?></td>
					<td>
						<?php if ($task['TOP_TEXT'] !== ''): ?>
							<div><?php echo HTML::chars($task['TOP_TEXT']); ?></div>
						<?php endif; ?>
						<?php if ($task['BOTTOM_TEXT'] !== ''): ?>
							<div><?php echo HTML::chars($task['BOTTOM_TEXT']); ?></div>
						<?php endif; ?>
						<?php if ($task['TEXT'] === ''): ?>
							<span class="muted">—</span>
						<?php endif; ?>
					</td>
					<td>#<?php echo (int) $task['ID_TABLO']; ?></td>
					<td class="nowrap"><?php echo HTML::chars(Adtablo_Tasks::dates_text($task)); ?></td>
					<td class="nowrap"><?php echo HTML::chars(Adtablo_Tasks::times_text($task)); ?></td>
					<td class="num"><?php echo $task['DURATION'] ? (int) $task['DURATION'] : (int) $runtime['Duration']; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<div class="panel">
	<div class="panel-head">
		<h2>Последние записи журнала</h2>
		<a class="btn btn-sm" href="<?php echo URL::site('adtablo/log'); ?>">Весь журнал</a>
	</div>
	<div class="table-wrap">
		<table>
			<thead>
			<tr>
				<th>ID</th>
				<th class="nowrap">Начало</th>
				<th>Задача</th>
				<th>Текст</th>
				<th>Табло</th>
				<th class="nowrap">Прервано</th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($recent)): ?>
				<tr><td colspan="6" class="empty">Журнал пуст.</td></tr>
			<?php endif; ?>
			<?php foreach ($recent as $row): ?>
				<tr>
					<td class="mono"><?php echo (int) $row['ID']; ?></td>
					<td class="nowrap mono"><?php echo HTML::chars($row['START']); ?></td>
					<td class="mono">
						<?php if ($row['ID_TASK']): ?>
							#<?php echo (int) $row['ID_TASK']; ?>
						<?php else: ?>
							<span class="muted">внешнее</span>
						<?php endif; ?>
					</td>
					<td><?php echo HTML::chars($row['TEXT']); ?></td>
					<td>#<?php echo (int) $row['ID_TABLO']; ?></td>
					<td class="nowrap mono"><?php echo $row['INTERRUPT'] ? HTML::chars($row['INTERRUPT']) : '<span class="muted">—</span>'; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
