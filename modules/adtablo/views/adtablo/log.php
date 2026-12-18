<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1 class="h5 mb-1">Журнал вывода</h1>
<p class="small text-body-secondary mb-2">
	Таблица ad_log: что и когда выводилось на табло. Прерывание — момент, когда показ рекламы
	перебило сообщение CVS.
</p>

<div class="card mb-2">
	<div class="card-body p-2">
		<form method="get" action="<?php echo URL::site('adtablo/log'); ?>">
			<div class="row g-2 align-items-end">
				<div class="col-sm-6 col-lg-2">
					<label for="from" class="form-label small mb-1">С даты</label>
					<input id="from" type="date" name="from" class="form-control form-control-sm" value="<?php echo HTML::chars($filters['from']); ?>">
				</div>
				<div class="col-sm-6 col-lg-2">
					<label for="to" class="form-label small mb-1">По дату</label>
					<input id="to" type="date" name="to" class="form-control form-control-sm" value="<?php echo HTML::chars($filters['to']); ?>">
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
				<div class="col-sm-6 col-lg-3">
					<label for="task" class="form-label small mb-1">Задача</label>
					<select id="task" name="task" class="form-select form-select-sm">
						<option value="0">все</option>
						<?php foreach ($tasks as $task): ?>
							<option value="<?php echo (int) $task['ID']; ?>" <?php echo ($filters['task'] === (int) $task['ID']) ? 'selected' : ''; ?>>
								#<?php echo (int) $task['ID']; ?> — <?php echo HTML::chars(mb_substr($task['TEXT'], 0, 40)); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-sm-6 col-lg-auto">
					<input type="hidden" name="external" value="0">
					<div class="form-check mb-2">
						<input class="form-check-input" type="checkbox" id="external" name="external" value="1" <?php echo $filters['external'] ? 'checked' : ''; ?>>
						<label class="form-check-label small" for="external">только внешние</label>
					</div>
				</div>
			</div>

			<div class="d-flex flex-wrap gap-1 mt-2">
				<button class="btn btn-sm btn-primary" type="submit">Применить</button>
				<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo/log'); ?>?from=&amp;to=">За всё время</a>
				<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo/log_csv'); ?><?php echo $query ? '?'.HTML::chars($query) : ''; ?>">Экспорт CSV</a>
			</div>
		</form>
	</div>
</div>

<div class="card mb-2">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-1 py-1 px-2">
		<h2 class="small fw-semibold mb-0">Записей: <?php echo (int) $result['total']; ?></h2>
		<span class="small text-body-secondary">страница <?php echo (int) $result['page']; ?> из <?php echo (int) $result['pages']; ?></span>
	</div>
	<div class="table-responsive">
		<table class="table table-sm table-hover align-middle small mb-0">
			<thead>
			<tr>
				<th scope="col" style="width:70px">ID</th>
				<th scope="col" class="text-nowrap">Начало</th>
				<th scope="col">Задача</th>
				<th scope="col">Текст</th>
				<th scope="col">Табло</th>
				<th scope="col" class="text-nowrap">Прервано</th>
				<th scope="col" class="text-end">Показано, с</th>
				<th scope="col">Тип</th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($result['rows'])): ?>
				<tr>
					<td colspan="8" class="text-center text-body-secondary py-2">Записей за выбранный период нет.</td>
				</tr>
			<?php endif; ?>
			<?php foreach ($result['rows'] as $row): ?>
				<tr>
					<td class="font-monospace small"><?php echo (int) $row['ID']; ?></td>
					<td class="text-nowrap font-monospace small"><?php echo HTML::chars($row['START']); ?></td>
					<td class="font-monospace small">
						<?php if ($row['ID_TASK']): ?>
							#<?php echo (int) $row['ID_TASK']; ?>
						<?php else: ?>
							<span class="text-body-secondary">—</span>
						<?php endif; ?>
					</td>
					<td class="text-break"><?php echo HTML::chars($row['TEXT']); ?></td>
					<td class="text-nowrap">#<?php echo (int) $row['ID_TABLO']; ?></td>
					<td class="text-nowrap font-monospace small"><?php echo $row['INTERRUPT'] ? HTML::chars($row['INTERRUPT']) : '<span class="text-body-secondary">—</span>'; ?></td>
					<td class="text-end"><?php echo (int) $row['DURATION']; ?></td>
					<td>
						<?php if ($row['EXTERNAL']): ?>
							<span class="badge rounded-pill text-bg-info">внешнее</span>
						<?php else: ?>
							<span class="badge rounded-pill text-bg-secondary">реклама</span>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<?php if ($result['pages'] > 1): ?>
	<?php
	$base = URL::site('adtablo/log');
	$query = $query ? $query.'&' : '';
	$current = (int) $result['page'];
	$pages = (int) $result['pages'];
	?>
	<nav class="mt-2" aria-label="Навигация по страницам журнала">
		<ul class="pagination pagination-sm mb-0">
			<?php if ($current > 1): ?>
				<li class="page-item"><a class="page-link" href="<?php echo $base.'?'.$query.'page=1'; ?>">« Первая</a></li>
				<li class="page-item"><a class="page-link" href="<?php echo $base.'?'.$query.'page='.($current - 1); ?>">← Назад</a></li>
			<?php endif; ?>
			<li class="page-item disabled"><span class="page-link"><?php echo $current; ?> / <?php echo $pages; ?></span></li>
			<?php if ($current < $pages): ?>
				<li class="page-item"><a class="page-link" href="<?php echo $base.'?'.$query.'page='.($current + 1); ?>">Вперёд →</a></li>
				<li class="page-item"><a class="page-link" href="<?php echo $base.'?'.$query.'page='.$pages; ?>">Последняя »</a></li>
			<?php endif; ?>
		</ul>
	</nav>
<?php endif; ?>
