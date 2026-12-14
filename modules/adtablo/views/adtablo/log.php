<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1>Журнал вывода</h1>
<p class="sub">
	Таблица ad_log: что и когда выводилось на табло. Прерывание — момент, когда показ рекламы
	перебило сообщение CVS.
</p>

<div class="panel">
	<div class="panel-body">
		<form method="get" action="<?php echo URL::site('adtablo/log'); ?>">
			<div class="row2">
				<div class="field">
					<label for="from">С даты</label>
					<input id="from" type="date" name="from" value="<?php echo HTML::chars($filters['from']); ?>">
				</div>
				<div class="field">
					<label for="to">По дату</label>
					<input id="to" type="date" name="to" value="<?php echo HTML::chars($filters['to']); ?>">
				</div>
				<div class="field">
					<label for="tablo">Табло</label>
					<select id="tablo" name="tablo">
						<option value="0">все</option>
						<?php foreach ($tablos as $tablo): ?>
							<option value="<?php echo (int) $tablo['ID']; ?>" <?php echo ($filters['tablo'] === (int) $tablo['ID']) ? 'selected' : ''; ?>>
								#<?php echo (int) $tablo['ID']; ?> — <?php echo HTML::chars($tablo['NAME']); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="field">
					<label for="task">Задача</label>
					<select id="task" name="task">
						<option value="0">все</option>
						<?php foreach ($tasks as $task): ?>
							<option value="<?php echo (int) $task['ID']; ?>" <?php echo ($filters['task'] === (int) $task['ID']) ? 'selected' : ''; ?>>
								#<?php echo (int) $task['ID']; ?> — <?php echo HTML::chars(mb_substr($task['TEXT'], 0, 40)); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="field" style="flex:0 0 auto">
					<label>&nbsp;</label>
					<label class="check">
						<input type="hidden" name="external" value="0">
						<input type="checkbox" name="external" value="1" <?php echo $filters['external'] ? 'checked' : ''; ?>>
						только внешние
					</label>
				</div>
			</div>

			<div class="actions">
				<button class="btn btn-primary" type="submit">Применить</button>
				<a class="btn" href="<?php echo URL::site('adtablo/log'); ?>?from=&amp;to=">За всё время</a>
				<a class="btn" href="<?php echo URL::site('adtablo/log_csv'); ?><?php echo $query ? '?'.HTML::chars($query) : ''; ?>">Экспорт CSV</a>
			</div>
		</form>
	</div>
</div>

<div class="panel">
	<div class="panel-head">
		<h2>Записей: <?php echo (int) $result['total']; ?></h2>
		<span class="muted">страница <?php echo (int) $result['page']; ?> из <?php echo (int) $result['pages']; ?></span>
	</div>
	<div class="table-wrap">
		<table>
			<thead>
			<tr>
				<th style="width:70px">ID</th>
				<th class="nowrap">Начало</th>
				<th>Задача</th>
				<th>Текст</th>
				<th>Табло</th>
				<th class="nowrap">Прервано</th>
				<th class="num">Показано, с</th>
				<th>Тип</th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($result['rows'])): ?>
				<tr><td colspan="8" class="empty">Записей за выбранный период нет.</td></tr>
			<?php endif; ?>
			<?php foreach ($result['rows'] as $row): ?>
				<tr>
					<td class="mono"><?php echo (int) $row['ID']; ?></td>
					<td class="nowrap mono"><?php echo HTML::chars($row['START']); ?></td>
					<td class="mono">
						<?php if ($row['ID_TASK']): ?>
							#<?php echo (int) $row['ID_TASK']; ?>
						<?php else: ?>
							<span class="muted">—</span>
						<?php endif; ?>
					</td>
					<td><?php echo HTML::chars($row['TEXT']); ?></td>
					<td>#<?php echo (int) $row['ID_TABLO']; ?></td>
					<td class="nowrap mono"><?php echo $row['INTERRUPT'] ? HTML::chars($row['INTERRUPT']) : '<span class="muted">—</span>'; ?></td>
					<td class="num"><?php echo (int) $row['DURATION']; ?></td>
					<td>
						<?php if ($row['EXTERNAL']): ?>
							<span class="badge info">внешнее</span>
						<?php else: ?>
							<span class="badge">реклама</span>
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
	<div class="pager">
		<?php if ($current > 1): ?>
			<a class="btn btn-sm" href="<?php echo $base.'?'.$query.'page=1'; ?>">« Первая</a>
			<a class="btn btn-sm" href="<?php echo $base.'?'.$query.'page='.($current - 1); ?>">← Назад</a>
		<?php endif; ?>
		<span class="muted"><?php echo $current; ?> / <?php echo $pages; ?></span>
		<?php if ($current < $pages): ?>
			<a class="btn btn-sm" href="<?php echo $base.'?'.$query.'page='.($current + 1); ?>">Вперёд →</a>
			<a class="btn btn-sm" href="<?php echo $base.'?'.$query.'page='.$pages; ?>">Последняя »</a>
		<?php endif; ?>
	</div>
<?php endif; ?>
