<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1>Проверка вывода</h1>
<p class="sub">
	Ручной вывод текста на табло без ожидания расписания. Если табло занято сообщением CVS,
	вывод будет отклонён. Событие фиксируется в журнале как внешнее.
</p>

<?php if ($runtime['DryRun']): ?>
	<div class="flash error">Включён тестовый режим: команда на табло не уйдёт.</div>
<?php endif; ?>

<?php if ( ! empty($errors)): ?>
	<div class="errors">
		<ul>
			<?php foreach ($errors as $error): ?>
				<li><?php echo HTML::chars($error); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<?php if ($sent): ?>
	<div class="flash <?php echo $sent['ok'] ? 'success' : 'error'; ?>">
		<?php echo HTML::chars($sent['text']); ?>
		<?php if ( ! empty($sent['raw'])): ?>
			<br><span class="muted">Отправлено: <?php echo HTML::chars($sent['raw']); ?></span>
		<?php endif; ?>
		<?php if ( ! empty($sent['tablo'])): ?>
			<br><span class="muted">Табло: <?php echo HTML::chars($sent['tablo']['NAME']); ?>
			(<?php echo HTML::chars($sent['tablo']['IP']); ?>)</span>
		<?php endif; ?>
	</div>
<?php endif; ?>

<div class="panel">
	<div class="panel-body">
		<form method="post" action="<?php echo URL::site('adtablo/test'); ?>">
			<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">

			<div class="field">
				<label for="id_message">Готовый текст</label>
				<select id="id_message" name="id_message">
					<option value="0">— свой текст ниже —</option>
					<?php foreach ($messages as $message): ?>
						<option value="<?php echo (int) $message['ID']; ?>">
							#<?php echo (int) $message['ID']; ?> — <?php echo HTML::chars($message['TEXT']); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="field">
				<label for="text">Свой текст</label>
				<input id="text" type="text" name="text" maxlength="255" placeholder="Например: %date : %time">
				<div class="hint">Если выбран готовый текст, поле можно оставить пустым.</div>
			</div>

			<div class="field">
				<label for="id_tablo">Табло</label>
				<select id="id_tablo" name="id_tablo" required>
					<option value="">— выберите —</option>
					<?php foreach ($tablos as $tablo): ?>
						<option value="<?php echo (int) $tablo['ID']; ?>" <?php echo ($selected === (int) $tablo['ID']) ? 'selected' : ''; ?>>
							#<?php echo (int) $tablo['ID']; ?> — <?php echo HTML::chars($tablo['NAME']); ?>
							(<?php echo HTML::chars($tablo['IP']); ?>)
							<?php if (Adtablo_Mutex::busy($tablo['ID'])): ?> — занято CVS<?php endif; ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="actions">
				<button class="btn btn-primary" type="submit">Вывести на табло</button>
				<a class="btn" href="<?php echo URL::site('adtablo'); ?>">На панель</a>
			</div>
		</form>
	</div>
</div>

<div class="panel">
	<div class="panel-head">
		<h2>Мьютексы табло</h2>
	</div>
	<div class="table-wrap">
		<table>
			<thead>
			<tr><th>Табло</th><th>Мьютекс</th><th>Состояние</th></tr>
			</thead>
			<tbody>
			<?php foreach ($tablos as $tablo): ?>
				<tr>
					<td>#<?php echo (int) $tablo['ID']; ?> — <?php echo HTML::chars($tablo['NAME']); ?></td>
					<td class="mono"><?php echo HTML::chars(Adtablo_Mutex::name($tablo['ID'])); ?></td>
					<td>
						<?php if (Adtablo_Mutex::busy($tablo['ID'])): ?>
							<span class="badge warn">занято</span>
						<?php else: ?>
							<span class="badge ok">свободно</span>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
