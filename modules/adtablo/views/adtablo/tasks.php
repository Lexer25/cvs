<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
	<h1 class="h5 mb-0">Расписание рекламы</h1>
	<div class="d-flex flex-wrap gap-1 ms-auto">
		<a class="btn btn-sm btn-primary" href="<?php echo URL::site('adtablo/task'); ?>">Добавить задачу</a>
		<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo/messages'); ?>">Тексты</a>
	</div>
</div>
<p class="small text-body-secondary mb-2">
	Таблица ad_taskList. Диспетчер циклически перебирает активные задачи, попавшие в текущие дату и время,
	и показывает каждую заданную длительность. Если окна задач пересекаются, они чередуются.
</p>

<div class="card mb-2">
	<div class="card-body p-2">
		<form method="get" action="<?php echo URL::site('adtablo/tasks'); ?>">
			<div class="row g-2 align-items-end">
				<div class="col-sm-6 col-lg-4">
					<label for="q" class="form-label small mb-1">Поиск</label>
					<input id="q" type="search" name="q" class="form-control form-control-sm"
						   value="<?php echo HTML::chars($filters['q']); ?>"
						   placeholder="ID, задача, текст, табло">
				</div>
				<div class="col-sm-6 col-lg-3">
					<label for="tablo" class="form-label small mb-1">Табло</label>
					<select id="tablo" name="tablo" class="form-select form-select-sm">
						<option value="0">все</option>
						<?php foreach ($tablos as $tablo): ?>
							<option value="<?php echo (int) $tablo['ID']; ?>" <?php echo ($filters['tablo'] === (int) $tablo['ID']) ? 'selected' : ''; ?>>
								#<?php echo (int) $tablo['ID']; ?> — <?php echo HTML::chars($tablo['NAME']); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-sm-6 col-lg-2">
					<label for="status" class="form-label small mb-1">Статус</label>
					<select id="status" name="status" class="form-select form-select-sm">
						<option value="">любой</option>
						<option value="active_now" <?php echo ($filters['status'] === 'active_now') ? 'selected' : ''; ?>>активна сейчас</option>
						<option value="enabled" <?php echo ($filters['status'] === 'enabled') ? 'selected' : ''; ?>>включена</option>
						<option value="disabled" <?php echo ($filters['status'] === 'disabled') ? 'selected' : ''; ?>>выключена</option>
					</select>
				</div>
				<div class="col-sm-6 col-lg-3">
					<label for="date" class="form-label small mb-1">Действует на дату</label>
					<input id="date" type="date" name="date" class="form-control form-control-sm"
						   value="<?php echo HTML::chars($filters['date']); ?>">
				</div>
			</div>

			<div class="d-flex flex-wrap gap-1 mt-2">
				<button class="btn btn-sm btn-primary" type="submit">Применить</button>
				<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo/tasks'); ?>">Сбросить</a>
			</div>
		</form>
	</div>
</div>

<div class="card mb-2">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-1 py-1 px-2">
		<h2 class="small fw-semibold mb-0">
			<?php if ($has_filters): ?>
				Найдено задач: <?php echo count($tasks); ?> из <?php echo (int) $total_tasks; ?>
			<?php else: ?>
				Все задачи (<?php echo count($tasks); ?>)
			<?php endif; ?>
		</h2>
		<?php if ($has_filters): ?>
			<span class="small text-body-secondary">фильтры применены</span>
		<?php endif; ?>
	</div>
	<div class="table-responsive">
		<table class="table table-sm table-hover align-middle small mb-0">
			<thead>
			<tr>
				<th scope="col" style="width:70px">ID</th>
				<th scope="col">Текст</th>
				<th scope="col">Даты</th>
				<th scope="col">Время</th>
				<th scope="col" class="text-end">Показ, с</th>
				<th scope="col">Табло</th>
				<th scope="col">Статус</th>
				<th scope="col" style="width:250px"></th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($tasks)): ?>
				<tr>
					<td colspan="8" class="text-center text-body-secondary py-2">
						<?php echo $has_filters ? 'Задач по выбранным фильтрам нет.' : 'Задач пока нет. Добавьте первую.'; ?>
					</td>
				</tr>
			<?php endif; ?>
			<?php foreach ($tasks as $task): ?>
				<tr>
					<td class="font-monospace small">#<?php echo (int) $task['ID']; ?></td>
					<td>
						<?php if ($task['TOP_TEXT'] !== ''): ?>
							<div><?php echo HTML::chars($task['TOP_TEXT']); ?>
								<span class="small text-body-secondary">(<?php echo HTML::chars(Adtablo_Text::mode_labels()[$task['TOP_MODE']]); ?>)</span>
							</div>
						<?php endif; ?>
						<?php if ($task['BOTTOM_TEXT'] !== ''): ?>
							<div><?php echo HTML::chars($task['BOTTOM_TEXT']); ?>
								<span class="small text-body-secondary">(<?php echo HTML::chars(Adtablo_Text::mode_labels()[$task['BOTTOM_MODE']]); ?>)</span>
							</div>
						<?php endif; ?>
						<?php if ($task['TEXT'] === ''): ?>
							<span class="text-body-secondary">—</span>
						<?php endif; ?>
					</td>
					<td class="text-nowrap"><?php echo HTML::chars(Adtablo_Tasks::dates_text($task)); ?></td>
					<td class="text-nowrap"><?php echo HTML::chars(Adtablo_Tasks::times_text($task)); ?></td>
					<td class="text-end"><?php echo (int) $task['DURATION']; ?></td>
					<td class="text-nowrap">
						#<?php echo (int) $task['ID_TABLO']; ?>
						<?php
						$tablo_name = NULL;

						foreach ($tablos as $tablo)
						{
							if ($tablo['ID'] === $task['ID_TABLO'])
							{
								$tablo_name = $tablo['NAME'];
								break;
							}
						}
						?>
						<?php if ($tablo_name): ?>
							<div class="small text-body-secondary"><?php echo HTML::chars($tablo_name); ?></div>
						<?php endif; ?>
					</td>
					<td>
						<?php if ($task['ACTIVE_NOW']): ?>
							<span class="badge rounded-pill text-bg-success">активна сейчас</span>
						<?php elseif ($task['ISACTIVE']): ?>
							<span class="badge rounded-pill text-bg-info">включена</span>
						<?php else: ?>
							<span class="badge rounded-pill text-bg-secondary">выключена</span>
						<?php endif; ?>
					</td>
					<td>
						<div class="d-flex flex-wrap align-items-center gap-1">
							<a class="btn btn-sm btn-outline-primary py-0 px-2" href="<?php echo URL::site('adtablo/task/'.(int) $task['ID']); ?>">Изменить</a>
							<form class="d-inline" method="post" action="<?php echo URL::site('adtablo/task_toggle'); ?>">
								<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
								<input type="hidden" name="id" value="<?php echo (int) $task['ID']; ?>">
								<button class="btn btn-sm btn-outline-secondary py-0 px-2" type="submit"><?php echo $task['ISACTIVE'] ? 'Выключить' : 'Включить'; ?></button>
							</form>
							<form class="d-inline" method="post" action="<?php echo URL::site('adtablo/task_delete'); ?>"
								  onsubmit="return confirm('Удалить задачу #<?php echo (int) $task['ID']; ?>?');">
								<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
								<input type="hidden" name="id" value="<?php echo (int) $task['ID']; ?>">
								<button class="btn btn-sm btn-outline-danger py-0 px-2" type="submit">Удалить</button>
							</form>
						</div>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
