<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1 class="h5 mb-1"><?php echo $values['ID'] ? 'Задача #'.(int) $values['ID'] : 'Новая задача'; ?></h1>
<p class="small text-body-secondary mb-2">
	Задача задаёт текст, период и часы показа, длительность одного блока и табло.
	Пустые даты означают «без ограничения», пустое время — круглосуточно.
</p>

<?php if ( ! empty($errors)): ?>
	<div class="alert alert-danger py-2 small mb-2" role="alert">
		<ul class="mb-0 ps-3">
			<?php foreach ($errors as $error): ?>
				<li><?php echo HTML::chars($error); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<form method="post" action="<?php echo URL::site('adtablo/task'.($values['ID'] ? '/'.(int) $values['ID'] : '')); ?>">
	<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">

	<div class="card mb-2">
		<div class="card-body p-2">
			<div class="row g-2">
				<div class="col-lg-6">
					<label for="id_mess" class="form-label small mb-1">Рекламный текст</label>
					<select id="id_mess" name="id_mess" class="form-select form-select-sm" required>
						<option value="">— выберите текст —</option>
						<?php foreach ($messages as $message): ?>
							<option value="<?php echo (int) $message['ID']; ?>"
								<?php echo ((int) $values['ID_MESS'] === (int) $message['ID']) ? 'selected' : ''; ?>>
								#<?php echo (int) $message['ID']; ?> — <?php echo HTML::chars($message['TEXT']); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<div class="form-text">
						Нет нужного текста? <a href="<?php echo URL::site('adtablo/message'); ?>">Добавьте его</a>.
					</div>
				</div>
				<div class="col-lg-6">
					<label for="id_tablo" class="form-label small mb-1">Табло</label>
					<select id="id_tablo" name="id_tablo" class="form-select form-select-sm" required>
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

				<div class="col-6 col-lg-3">
					<label for="startdate" class="form-label small mb-1">Дата начала</label>
					<input id="startdate" type="date" name="startdate" class="form-control form-control-sm" value="<?php echo HTML::chars($values['STARTDATE']); ?>">
				</div>
				<div class="col-6 col-lg-3">
					<label for="stopdate" class="form-label small mb-1">Дата окончания</label>
					<input id="stopdate" type="date" name="stopdate" class="form-control form-control-sm" value="<?php echo HTML::chars($values['STOPDATE']); ?>">
				</div>
				<div class="col-6 col-lg-3">
					<label for="starttime" class="form-label small mb-1">Время начала</label>
					<input id="starttime" type="time" name="starttime" class="form-control form-control-sm" value="<?php echo HTML::chars(substr($values['STARTTIME'], 0, 5)); ?>">
				</div>
				<div class="col-6 col-lg-3">
					<label for="stoptime" class="form-label small mb-1">Время окончания</label>
					<input id="stoptime" type="time" name="stoptime" class="form-control form-control-sm" value="<?php echo HTML::chars(substr($values['STOPTIME'], 0, 5)); ?>">
					<div class="form-text">Если время окончания меньше времени начала, окно переходит через полночь.</div>
				</div>

				<div class="col-6 col-lg-3">
					<label for="duration" class="form-label small mb-1">Длительность показа, с</label>
					<div class="input-group input-group-sm">
						<input id="duration" type="number" name="duration" class="form-control" min="5" max="3600"
							   value="<?php echo (int) $values['DURATION']; ?>">
						<span class="input-group-text">с</span>
					</div>
				</div>
				<div class="col-6 col-lg-9 d-flex align-items-end">
					<input type="hidden" name="isactive" value="0">
					<div class="form-check mb-1">
						<input class="form-check-input" type="checkbox" id="isactive" name="isactive" value="1" <?php echo $values['ISACTIVE'] ? 'checked' : ''; ?>>
						<label class="form-check-label" for="isactive">Задача активна</label>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="d-flex flex-wrap gap-1">
		<button class="btn btn-sm btn-primary" type="submit">Сохранить</button>
		<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo/tasks'); ?>">Отмена</a>
	</div>
</form>
