<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1><?php echo $values['ID'] ? 'Задача #'.(int) $values['ID'] : 'Новая задача'; ?></h1>
<p class="sub">
	Задача задаёт текст, период и часы показа, длительность одного блока и табло.
	Пустые даты означают «без ограничения», пустое время — круглосуточно.
</p>

<?php if ( ! empty($errors)): ?>
	<div class="errors">
		<ul>
			<?php foreach ($errors as $error): ?>
				<li><?php echo HTML::chars($error); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<div class="panel">
	<div class="panel-body">
		<form method="post" action="<?php echo URL::site('adtablo/task'.($values['ID'] ? '/'.(int) $values['ID'] : '')); ?>">
			<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">

			<div class="field">
				<label for="id_mess">Рекламный текст</label>
				<select id="id_mess" name="id_mess" required>
					<option value="">— выберите текст —</option>
					<?php foreach ($messages as $message): ?>
						<option value="<?php echo (int) $message['ID']; ?>"
							<?php echo ((int) $values['ID_MESS'] === (int) $message['ID']) ? 'selected' : ''; ?>>
							#<?php echo (int) $message['ID']; ?> — <?php echo HTML::chars($message['TEXT']); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<div class="hint">
					Нет нужного текста? <a href="<?php echo URL::site('adtablo/message'); ?>">Добавьте его</a>.
				</div>
			</div>

			<div class="row2">
				<div class="field">
					<label for="startdate">Дата начала</label>
					<input id="startdate" type="date" name="startdate" value="<?php echo HTML::chars($values['STARTDATE']); ?>">
				</div>
				<div class="field">
					<label for="stopdate">Дата окончания</label>
					<input id="stopdate" type="date" name="stopdate" value="<?php echo HTML::chars($values['STOPDATE']); ?>">
				</div>
			</div>

			<div class="row2">
				<div class="field">
					<label for="starttime">Время начала</label>
					<input id="starttime" type="time" name="starttime" value="<?php echo HTML::chars(substr($values['STARTTIME'], 0, 5)); ?>">
				</div>
				<div class="field">
					<label for="stoptime">Время окончания</label>
					<input id="stoptime" type="time" name="stoptime" value="<?php echo HTML::chars(substr($values['STOPTIME'], 0, 5)); ?>">
					<div class="hint">Если время окончания меньше времени начала, окно переходит через полночь.</div>
				</div>
			</div>

			<div class="row2">
				<div class="field">
					<label for="duration">Длительность показа, с</label>
					<input id="duration" type="number" name="duration" min="5" max="3600"
						   value="<?php echo (int) $values['DURATION']; ?>">
				</div>
				<div class="field">
					<label for="id_tablo">Табло</label>
					<select id="id_tablo" name="id_tablo" required>
						<option value="">— выберите табло —</option>
						<?php foreach ($tablos as $tablo): ?>
							<option value="<?php echo (int) $tablo['ID']; ?>"
								<?php echo ((int) $values['ID_TABLO'] === (int) $tablo['ID']) ? 'selected' : ''; ?>>
								#<?php echo (int) $tablo['ID']; ?> — <?php echo HTML::chars($tablo['NAME']); ?>
								(<?php echo HTML::chars($tablo['IP']); ?>)
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>

			<div class="field">
				<label class="check">
					<input type="hidden" name="isactive" value="0">
					<input type="checkbox" name="isactive" value="1" <?php echo $values['ISACTIVE'] ? 'checked' : ''; ?>>
					Задача активна
				</label>
			</div>

			<div class="actions">
				<button class="btn btn-primary" type="submit">Сохранить</button>
				<a class="btn" href="<?php echo URL::site('adtablo/tasks'); ?>">Отмена</a>
			</div>
		</form>
	</div>
</div>
