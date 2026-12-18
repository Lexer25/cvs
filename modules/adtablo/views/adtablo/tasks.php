<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1>Расписание рекламы</h1>
<p class="sub">
	Таблица ad_taskList. Диспетчер циклически перебирает активные задачи, попавшие в текущие дату и время,
	и показывает каждую заданную длительность. Если окна задач пересекаются, они чередуются.
</p>

<div class="actions" style="margin-bottom:14px">
	<a class="btn btn-primary" href="<?php echo URL::site('adtablo/task'); ?>">Добавить задачу</a>
	<a class="btn" href="<?php echo URL::site('adtablo/messages'); ?>">Тексты</a>
</div>

<div class="panel">
	<div class="panel-head">
		<h2>Все задачи (<?php echo count($tasks); ?>)</h2>
	</div>
	<div class="table-wrap">
		<table>
			<thead>
			<tr>
				<th style="width:70px">ID</th>
				<th>Текст</th>
				<th>Даты</th>
				<th>Время</th>
				<th class="num">Показ, с</th>
				<th>Табло</th>
				<th>Статус</th>
				<th style="width:170px"></th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($tasks)): ?>
				<tr><td colspan="8" class="empty">Задач пока нет. Добавьте первую.</td></tr>
			<?php endif; ?>
			<?php foreach ($tasks as $task): ?>
				<tr>
					<td class="mono">#<?php echo (int) $task['ID']; ?></td>
					<td>
						<?php if ($task['TOP_TEXT'] !== ''): ?>
							<div><?php echo HTML::chars($task['TOP_TEXT']); ?>
								<span class="muted" style="font-size:11px">(<?php echo HTML::chars(Adtablo_Text::mode_labels()[$task['TOP_MODE']]); ?>)</span>
							</div>
						<?php endif; ?>
						<?php if ($task['BOTTOM_TEXT'] !== ''): ?>
							<div><?php echo HTML::chars($task['BOTTOM_TEXT']); ?>
								<span class="muted" style="font-size:11px">(<?php echo HTML::chars(Adtablo_Text::mode_labels()[$task['BOTTOM_MODE']]); ?>)</span>
							</div>
						<?php endif; ?>
						<?php if ($task['TEXT'] === ''): ?>
							<span class="muted">—</span>
						<?php endif; ?>
					</td>
					<td class="nowrap"><?php echo HTML::chars(Adtablo_Tasks::dates_text($task)); ?></td>
					<td class="nowrap"><?php echo HTML::chars(Adtablo_Tasks::times_text($task)); ?></td>
					<td class="num"><?php echo (int) $task['DURATION']; ?></td>
					<td class="nowrap">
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
							<div class="muted" style="font-size:11px"><?php echo HTML::chars($tablo_name); ?></div>
						<?php endif; ?>
					</td>
					<td>
						<?php if ($task['ACTIVE_NOW']): ?>
							<span class="badge ok">активна сейчас</span>
						<?php elseif ($task['ISACTIVE']): ?>
							<span class="badge info">включена</span>
						<?php else: ?>
							<span class="badge">выключена</span>
						<?php endif; ?>
					</td>
					<td>
						<div class="actions">
							<a class="btn btn-sm" href="<?php echo URL::site('adtablo/task/'.(int) $task['ID']); ?>">Изменить</a>
							<form class="inline" method="post" action="<?php echo URL::site('adtablo/task_toggle'); ?>">
								<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
								<input type="hidden" name="id" value="<?php echo (int) $task['ID']; ?>">
								<button class="btn btn-sm" type="submit"><?php echo $task['ISACTIVE'] ? 'Выключить' : 'Включить'; ?></button>
							</form>
							<form class="inline" method="post" action="<?php echo URL::site('adtablo/task_delete'); ?>"
								  onsubmit="return confirm('Удалить задачу #<?php echo (int) $task['ID']; ?>?');">
								<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
								<input type="hidden" name="id" value="<?php echo (int) $task['ID']; ?>">
								<button class="btn btn-sm btn-danger" type="submit">Удалить</button>
							</form>
						</div>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
