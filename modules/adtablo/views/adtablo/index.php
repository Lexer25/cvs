<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
	<h1 class="h5 mb-0">Панель менеджера рекламы</h1>
	<span class="small text-body-secondary">Сейчас <?php echo date('d.m.Y H:i:s', $server_now); ?></span>
	<div class="d-flex flex-wrap align-items-center gap-1 ms-auto">
		<form class="d-inline" method="post" action="<?php echo URL::site('adtablo/toggle_enabled'); ?>">
			<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
			<button class="btn btn-sm <?php echo $runtime['Enabled'] ? 'btn-danger' : 'btn-primary'; ?>" type="submit">
				<?php echo $runtime['Enabled'] ? 'Остановить рекламу' : 'Включить рекламу'; ?>
			</button>
		</form>
		<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo/test'); ?>">Проверка вывода</a>
		<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo/settings'); ?>">Настройки</a>
		<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo/install'); ?>">Установка / SQL</a>
	</div>
</div>

<?php if ($runtime['DryRun']): ?>
	<div class="alert alert-warning py-2 small mb-2" role="alert">
		Включён тестовый режим: команды на табло не отправляются. Отключите его на странице
		<a class="alert-link" href="<?php echo URL::site('adtablo/settings'); ?>">Настройки</a> после проверки расписания.
	</div>
<?php endif; ?>

<?php if ( ! $heartbeat): ?>
	<div class="alert alert-danger py-2 small mb-2" role="alert">
		Диспетчер ещё не запускался. Запустите
		<code>modules\adtablo\bin\run_adtablo.bat</code>
		(или задание планировщика, см. README модуля). Без него реклама на табло не выводится.
	</div>
<?php elseif ((int) $heartbeat['age'] > 15): ?>
	<div class="alert alert-danger py-2 small mb-2" role="alert">
		Диспетчер не отвечает <?php echo (int) $heartbeat['age']; ?> с (последний тик
		<?php echo HTML::chars($heartbeat['time']); ?>, PID <?php echo (int) $heartbeat['pid']; ?>).
		Проверьте, запущен ли процесс.
	</div>
<?php endif; ?>

<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-5 g-2 mb-2">
	<div class="col">
		<div class="card h-100">
			<div class="card-body p-2">
				<div class="d-flex align-items-baseline justify-content-between gap-2">
					<span class="small text-body-secondary text-uppercase fw-semibold">Диспетчер</span>
					<span class="fw-semibold text-nowrap">
						<?php if ( ! $heartbeat): ?>
							<span class="text-danger">не запущен</span>
						<?php elseif ((int) $heartbeat['age'] > 15): ?>
							<span class="text-danger">нет связи</span>
						<?php else: ?>
							<span class="text-success">работает</span>
						<?php endif; ?>
					</span>
				</div>
				<div class="small text-body-secondary lh-sm">
					<?php if ($heartbeat): ?>
						PID <?php echo (int) $heartbeat['pid']; ?> · <?php echo (int) $heartbeat['age']; ?> с назад
					<?php else: ?>
						запустите bin\run_adtablo.bat
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>

	<div class="col">
		<div class="card h-100">
			<div class="card-body p-2">
				<div class="d-flex align-items-baseline justify-content-between gap-2">
					<span class="small text-body-secondary text-uppercase fw-semibold">Реклама</span>
					<span class="fw-semibold text-nowrap">
						<?php echo $runtime['Enabled'] ? '<span class="text-success">включена</span>' : '<span class="text-body-secondary">выключена</span>'; ?>
					</span>
				</div>
				<div class="small text-body-secondary lh-sm">
					блок <?php echo (int) $runtime['Duration']; ?> с · опрос <?php echo (int) $runtime['CheckInterval']; ?> с
					· мьютекс <?php echo (int) $runtime['TabloBusyTtl']; ?> с
				</div>
			</div>
		</div>
	</div>

	<div class="col">
		<div class="card h-100">
			<div class="card-body p-2">
				<div class="d-flex align-items-baseline justify-content-between gap-2">
					<span class="small text-body-secondary text-uppercase fw-semibold">Тексты</span>
					<span class="fw-semibold"><?php echo count($messages); ?></span>
				</div>
				<div class="small text-body-secondary lh-sm">
					<a href="<?php echo URL::site('adtablo/messages'); ?>">открыть список</a> ·
					задач в расписании: <?php echo count($tasks); ?>
				</div>
			</div>
		</div>
	</div>

	<div class="col">
		<div class="card h-100">
			<div class="card-body p-2">
				<div class="d-flex align-items-baseline justify-content-between gap-2">
					<span class="small text-body-secondary text-uppercase fw-semibold">Активны сейчас</span>
					<span class="fw-semibold"><?php echo count($active); ?></span>
				</div>
				<div class="small text-body-secondary lh-sm">
					<?php if (count($active)): ?>
						задач попадают в текущие дату и время
					<?php elseif ($next_start): ?>
						ближайший старт: <?php echo date('d.m.Y H:i', $next_start); ?>
					<?php else: ?>
						активных задач нет
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>

	<div class="col">
		<div class="card h-100">
			<div class="card-body p-2">
				<div class="d-flex align-items-baseline justify-content-between gap-2">
					<span class="small text-body-secondary text-uppercase fw-semibold">Журнал сегодня</span>
					<span class="fw-semibold"><?php echo (int) $today_log; ?></span>
				</div>
				<div class="small text-body-secondary lh-sm">
					<a href="<?php echo URL::site('adtablo/log'); ?>">открыть журнал</a>
				</div>
			</div>
		</div>
	</div>
</div>

<div class="card mb-2">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-1 py-1 px-2">
		<h2 class="small fw-semibold mb-0">Состояние табло</h2>
		<span class="small text-body-secondary">обновляется автоматически</span>
	</div>
	<div class="table-responsive">
		<table class="table table-sm table-hover align-middle small mb-0">
			<thead>
			<tr>
				<th scope="col">Табло</th>
				<th scope="col">Содержимое табло</th>
				<th scope="col">Источник</th>
				<th scope="col" class="text-nowrap">До смены</th>
				<th scope="col" class="text-nowrap">Обновлено</th>
				<th scope="col">Мьютекс</th>
				<th scope="col">Диспетчер</th>
				<th scope="col"><span class="visually-hidden">Действия</span></th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($states)): ?>
				<tr>
					<td colspan="8" class="text-center text-body-secondary py-2">Табло не найдены: проверьте HL_PARAM и настройку DefaultTablo.</td>
				</tr>
			<?php endif; ?>
			<?php
			$labels = array(
				'shown'    => array('показ', 'text-bg-success'),
				'resumed'  => array('показ после CVS', 'text-bg-success'),
				'waiting'  => array('показ', 'text-bg-success'),
				'busy'     => array('занято CVS', 'text-bg-warning'),
				'idle'     => array('нет задач', 'text-bg-info'),
				'disabled' => array('выключено', 'text-bg-info'),
				'error'    => array('ошибка', 'text-bg-danger'),
				'retry'    => array('повтор', 'text-bg-warning'),
			);

			foreach ($states as $id => $row):
				$state = $row['state'];
				$display = $row['display'];
				$label = Arr::get($labels, $state['status'], array($state['status'], 'text-bg-secondary'));
				$tablo = $row['tablo'];
				$ends_in = Tablo_Display::ends_in($display, $server_now);
			?>
				<tr>
					<td>
						<b>#<?php echo (int) $id; ?></b>
						<?php echo $tablo ? HTML::chars($tablo['NAME']) : '<span class="text-body-secondary">не найдено</span>'; ?>
						<?php if ($tablo): ?>
							<div class="small text-body-secondary font-monospace"><?php echo HTML::chars($tablo['IP']); ?>:<?php echo (int) $tablo['PORT']; ?></div>
						<?php endif; ?>
					</td>
					<td class="text-break">
						<?php if (empty($display['known'])): ?>
							<span class="text-body-secondary">Нет данных</span>
						<?php elseif (empty($display['lines'])): ?>
							<span class="text-body-secondary">Экран очищен</span>
						<?php else: ?>
							<?php foreach ($display['lines'] as $line): ?>
								<div class="tablo-line-text mb-1"><?php echo HTML::chars($line['text']); ?></div>
							<?php endforeach; ?>
						<?php endif; ?>
					</td>
					<td class="text-break">
						<?php if (empty($display['known'])): ?>
							<span class="text-body-secondary">—</span>
						<?php else: ?>
							<?php echo HTML::chars(Tablo_Display::content_source_label($display)); ?>
						<?php endif; ?>
					</td>
					<td class="text-end text-nowrap">
						<?php if ($ends_in > 0): ?>
							<?php echo Adtablo_Text::duration($ends_in); ?>
						<?php else: ?>
							<span class="text-body-secondary">—</span>
						<?php endif; ?>
					</td>
					<td class="text-nowrap font-monospace small text-body-secondary">
						<?php if ($display['updated_at']): ?>
							<span title="<?php echo HTML::chars(date('d.m.Y H:i:s', $display['updated_at'])); ?>">
								<?php echo date('H:i:s', $display['updated_at']); ?>
							</span>
						<?php else: ?>
							—
						<?php endif; ?>
					</td>
					<td>
						<?php if ($row['mutex']['busy']): ?>
							<span class="badge rounded-pill text-bg-warning">занято</span>
						<?php else: ?>
							<span class="badge rounded-pill text-bg-success">свободно</span>
						<?php endif; ?>
					</td>
					<td>
						<span class="badge rounded-pill <?php echo HTML::chars($label[1]); ?>"><?php echo HTML::chars($label[0]); ?></span>
						<?php if ( ! empty($state['error'])): ?>
							<div class="small text-danger mt-1"><?php echo HTML::chars($state['error']); ?></div>
						<?php endif; ?>
						<?php if ( ! empty($state['note']) AND empty($state['error'])): ?>
							<div class="small text-body-secondary mt-1"><?php echo HTML::chars($state['note']); ?></div>
						<?php endif; ?>
					</td>
					<td>
						<?php if ($row['mutex']['busy']): ?>
							<form class="d-inline" method="post" action="<?php echo URL::site('adtablo/mutex_clear'); ?>"
								  onsubmit="return confirm('Снять мьютекс табло #<?php echo (int) $id; ?>? Если CVS сейчас выводит сообщение, оно может быть перебито рекламой.');">
								<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
								<input type="hidden" name="id_tablo" value="<?php echo (int) $id; ?>">
								<button class="btn btn-sm btn-outline-danger py-0 px-2" type="submit">Снять мьютекс</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<div class="card mb-2">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-1 py-1 px-2">
		<h2 class="small fw-semibold mb-0">Активные задачи расписания</h2>
		<a class="small" href="<?php echo URL::site('adtablo/tasks'); ?>">Все задачи</a>
	</div>
	<div class="table-responsive">
		<table class="table table-sm table-hover align-middle small mb-0">
			<thead>
			<tr>
				<th scope="col">ID</th>
				<th scope="col">Текст</th>
				<th scope="col">Табло</th>
				<th scope="col">Даты</th>
				<th scope="col">Время</th>
				<th scope="col" class="text-end">Показ, с</th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($active)): ?>
				<tr>
					<td colspan="6" class="text-center text-body-secondary py-2">
						Сейчас нет активных задач.
						<?php if ($next_start): ?>
							Ближайший старт: <b><?php echo date('d.m.Y H:i', $next_start); ?></b>.
						<?php endif; ?>
					</td>
				</tr>
			<?php endif; ?>
			<?php foreach ($active as $task): ?>
				<tr>
					<td class="font-monospace small">#<?php echo (int) $task['ID']; ?></td>
					<td>
						<?php if ($task['TOP_TEXT'] !== ''): ?>
							<div><?php echo HTML::chars($task['TOP_TEXT']); ?></div>
						<?php endif; ?>
						<?php if ($task['BOTTOM_TEXT'] !== ''): ?>
							<div><?php echo HTML::chars($task['BOTTOM_TEXT']); ?></div>
						<?php endif; ?>
						<?php if ($task['TEXT'] === ''): ?>
							<span class="text-body-secondary">—</span>
						<?php endif; ?>
					</td>
					<td class="text-nowrap">#<?php echo (int) $task['ID_TABLO']; ?></td>
					<td class="text-nowrap"><?php echo HTML::chars(Adtablo_Tasks::dates_text($task)); ?></td>
					<td class="text-nowrap"><?php echo HTML::chars(Adtablo_Tasks::times_text($task)); ?></td>
					<td class="text-end"><?php echo $task['DURATION'] ? (int) $task['DURATION'] : (int) $runtime['Duration']; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<div class="card mb-2">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-1 py-1 px-2">
		<h2 class="small fw-semibold mb-0">Последние записи журнала</h2>
		<a class="small" href="<?php echo URL::site('adtablo/log'); ?>">Весь журнал</a>
	</div>
	<div class="table-responsive">
		<table class="table table-sm table-hover align-middle small mb-0">
			<thead>
			<tr>
				<th scope="col">ID</th>
				<th scope="col" class="text-nowrap">Начало</th>
				<th scope="col">Задача</th>
				<th scope="col">Текст</th>
				<th scope="col">Табло</th>
				<th scope="col" class="text-nowrap">Прервано</th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($recent)): ?>
				<tr>
					<td colspan="6" class="text-center text-body-secondary py-2">Журнал пуст.</td>
				</tr>
			<?php endif; ?>
			<?php foreach ($recent as $row): ?>
				<tr>
					<td class="font-monospace small"><?php echo (int) $row['ID']; ?></td>
					<td class="text-nowrap font-monospace small"><?php echo HTML::chars($row['START']); ?></td>
					<td class="font-monospace small">
						<?php if ($row['ID_TASK']): ?>
							#<?php echo (int) $row['ID_TASK']; ?>
						<?php else: ?>
							<span class="text-body-secondary">внешнее</span>
						<?php endif; ?>
					</td>
					<td class="text-break"><?php echo HTML::chars($row['TEXT']); ?></td>
					<td class="text-nowrap">#<?php echo (int) $row['ID_TABLO']; ?></td>
					<td class="text-nowrap font-monospace small"><?php echo $row['INTERRUPT'] ? HTML::chars($row['INTERRUPT']) : '<span class="text-body-secondary">—</span>'; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
