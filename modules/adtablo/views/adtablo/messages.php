<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1>Рекламные тексты</h1>
<p class="sub">
	Таблица ad_messages. В тексте можно использовать подстановки <span class="code">%date</span>
	и <span class="code">%time</span>. Параметры оформления (например
	<span class="code">{color:#ffffff}</span>) передаются перед текстом.
</p>

<div class="actions" style="margin-bottom:14px">
	<a class="btn btn-primary" href="<?php echo URL::site('adtablo/message'); ?>">Добавить текст</a>
	<a class="btn" href="<?php echo URL::site('adtablo/tasks'); ?>">Расписание</a>
</div>

<div class="panel">
	<div class="panel-head">
		<h2>Все тексты (<?php echo count($messages); ?>)</h2>
	</div>
	<div class="table-wrap">
		<table>
			<thead>
			<tr>
				<th style="width:70px">ID</th>
				<th>Текст</th>
				<th>Параметры</th>
				<th>Пример вывода</th>
				<th class="num">Задач</th>
				<th style="width:150px"></th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($messages)): ?>
				<tr><td colspan="6" class="empty">Текстов пока нет. Добавьте первый.</td></tr>
			<?php endif; ?>
			<?php foreach ($messages as $message): ?>
				<tr>
					<td class="mono">#<?php echo (int) $message['ID']; ?></td>
					<td><?php echo HTML::chars($message['TEXT']); ?></td>
					<td class="mono"><?php echo $message['PARAMS'] !== '' ? HTML::chars($message['PARAMS']) : '<span class="muted">—</span>'; ?></td>
					<td class="muted"><?php echo HTML::chars(Adtablo_Text::render($message['TEXT'], '', time())); ?></td>
					<td class="num"><?php echo (int) $message['TASK_COUNT']; ?></td>
					<td>
						<div class="actions">
							<a class="btn btn-sm" href="<?php echo URL::site('adtablo/message/'.(int) $message['ID']); ?>">Изменить</a>
							<form class="inline" method="post" action="<?php echo URL::site('adtablo/message_delete'); ?>"
								  onsubmit="return confirm('Удалить текст #<?php echo (int) $message['ID']; ?>?');">
								<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
								<input type="hidden" name="id" value="<?php echo (int) $message['ID']; ?>">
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
