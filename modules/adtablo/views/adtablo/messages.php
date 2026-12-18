<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
	<h1 class="h5 mb-0">Рекламные тексты</h1>
	<div class="d-flex flex-wrap gap-1 ms-auto">
		<a class="btn btn-sm btn-primary" href="<?php echo URL::site('adtablo/message'); ?>">Добавить текст</a>
		<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo/tasks'); ?>">Расписание</a>
	</div>
</div>
<p class="small text-body-secondary mb-2">
	Таблица ad_messages. Каждое объявление состоит из двух строк (верхней и нижней),
	у каждой строки свои параметры: фиксированная надпись (<code>fixed</code>)
	или бегущая строка (<code>scroll</code>). В тексте можно использовать
	подстановки <code>%date</code> и <code>%time</code>.
</p>

<div class="card mb-2">
	<div class="card-header py-1 px-2">
		<h2 class="small fw-semibold mb-0">Все тексты (<?php echo count($messages); ?>)</h2>
	</div>
	<div class="table-responsive">
		<table class="table table-sm table-hover align-middle small mb-0">
			<thead>
			<tr>
				<th scope="col" style="width:70px">ID</th>
				<th scope="col">Верхняя строка</th>
				<th scope="col">Нижняя строка</th>
				<th scope="col">Пример вывода</th>
				<th scope="col" class="text-end">Задач</th>
				<th scope="col" style="width:150px"></th>
			</tr>
			</thead>
			<tbody>
			<?php if (empty($messages)): ?>
				<tr>
					<td colspan="6" class="text-center text-body-secondary py-2">Текстов пока нет. Добавьте первый.</td>
				</tr>
			<?php endif; ?>
			<?php foreach ($messages as $message): ?>
				<tr>
					<td class="font-monospace small">#<?php echo (int) $message['ID']; ?></td>
					<td>
						<?php echo $message['TOP_TEXT'] !== '' ? HTML::chars($message['TOP_TEXT']) : '<span class="text-body-secondary">—</span>'; ?>
						<div class="small text-body-secondary font-monospace">
							<?php echo HTML::chars(Adtablo_Text::mode_labels()[$message['TOP_MODE']]); ?>
							<?php if ($message['TOP_FORMAT'] !== ''): ?>
								· <?php echo HTML::chars($message['TOP_FORMAT']); ?>
							<?php endif; ?>
						</div>
					</td>
					<td>
						<?php echo $message['BOTTOM_TEXT'] !== '' ? HTML::chars($message['BOTTOM_TEXT']) : '<span class="text-body-secondary">—</span>'; ?>
						<div class="small text-body-secondary font-monospace">
							<?php echo HTML::chars(Adtablo_Text::mode_labels()[$message['BOTTOM_MODE']]); ?>
							<?php if ($message['BOTTOM_FORMAT'] !== ''): ?>
								· <?php echo HTML::chars($message['BOTTOM_FORMAT']); ?>
							<?php endif; ?>
						</div>
					</td>
					<td class="text-body-secondary">
						<div><?php echo HTML::chars(Adtablo_Text::render($message['TOP_TEXT'], $message['TOP_PARAMS'], time())); ?></div>
						<div><?php echo HTML::chars(Adtablo_Text::render($message['BOTTOM_TEXT'], $message['BOTTOM_PARAMS'], time())); ?></div>
					</td>
					<td class="text-end"><?php echo (int) $message['TASK_COUNT']; ?></td>
					<td>
						<div class="d-flex flex-wrap align-items-center gap-1">
							<a class="btn btn-sm btn-outline-primary py-0 px-2" href="<?php echo URL::site('adtablo/message/'.(int) $message['ID']); ?>">Изменить</a>
							<form class="d-inline" method="post" action="<?php echo URL::site('adtablo/message_delete'); ?>"
								  onsubmit="return confirm('Удалить текст #<?php echo (int) $message['ID']; ?>?');">
								<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
								<input type="hidden" name="id" value="<?php echo (int) $message['ID']; ?>">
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
