<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1 class="h5 mb-1">Проверка вывода</h1>
<p class="small text-body-secondary mb-2">
	Ручной вывод текста на табло без ожидания расписания. Если табло занято сообщением CVS,
	вывод будет отклонён. Событие фиксируется в журнале как внешнее.
</p>

<?php if ($runtime['DryRun']): ?>
	<div class="alert alert-warning py-2 small mb-2" role="alert">Включён тестовый режим: команда на табло не уйдёт.</div>
<?php endif; ?>

<?php if ( ! empty($errors)): ?>
	<div class="alert alert-danger py-2 small mb-2" role="alert">
		<ul class="mb-0 ps-3">
			<?php foreach ($errors as $error): ?>
				<li><?php echo HTML::chars($error); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<?php if ($sent): ?>
	<div class="alert alert-<?php echo $sent['ok'] ? 'success' : 'danger'; ?> py-2 small mb-2" role="alert">
		<?php echo HTML::chars($sent['text']); ?>
		<?php if ( ! empty($sent['raw'])): ?>
			<div class="mt-1">Отправлено: <?php echo HTML::chars($sent['raw']); ?></div>
		<?php endif; ?>
		<?php if ( ! empty($sent['tablo'])): ?>
			<div class="mt-1">Табло: <?php echo HTML::chars($sent['tablo']['NAME']); ?>
			(<?php echo HTML::chars($sent['tablo']['IP']); ?>)</div>
		<?php endif; ?>
	</div>
<?php endif; ?>

<div class="card mb-2">
	<div class="card-body p-2">
		<form method="post" action="<?php echo URL::site('adtablo/test'); ?>">
			<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">

			<div class="row g-2">
				<div class="col-lg-4">
					<label for="id_message" class="form-label small mb-1">Готовый текст</label>
					<select id="id_message" name="id_message" class="form-select form-select-sm">
						<option value="0">— свой текст ниже —</option>
						<?php foreach ($messages as $message): ?>
							<option value="<?php echo (int) $message['ID']; ?>">
								#<?php echo (int) $message['ID']; ?> — <?php echo HTML::chars($message['TEXT']); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="col-lg-4">
					<label for="text" class="form-label small mb-1">Свой текст</label>
					<input id="text" type="text" name="text" class="form-control form-control-sm" maxlength="255" placeholder="Например: %date : %time">
					<div class="form-text">Если выбран готовый текст, поле можно оставить пустым.</div>
				</div>

				<div class="col-lg-4">
					<label for="id_tablo" class="form-label small mb-1">Табло</label>
					<select id="id_tablo" name="id_tablo" class="form-select form-select-sm" required>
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
			</div>

			<div class="d-flex flex-wrap gap-1 mt-2">
				<button class="btn btn-sm btn-primary" type="submit">Вывести на табло</button>
				<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo'); ?>">На панель</a>
			</div>
		</form>
	</div>
</div>

<div class="card mb-2">
	<div class="card-header py-1 px-2">
		<h2 class="small fw-semibold mb-0">Мьютексы табло</h2>
	</div>
	<div class="table-responsive">
		<table class="table table-sm table-hover align-middle small mb-0">
			<thead>
			<tr>
				<th scope="col">Табло</th>
				<th scope="col">Мьютекс</th>
				<th scope="col">Состояние</th>
			</tr>
			</thead>
			<tbody>
			<?php foreach ($tablos as $tablo): ?>
				<tr>
					<td>#<?php echo (int) $tablo['ID']; ?> — <?php echo HTML::chars($tablo['NAME']); ?></td>
					<td class="font-monospace small"><?php echo HTML::chars(Adtablo_Mutex::name($tablo['ID'])); ?></td>
					<td>
						<?php if (Adtablo_Mutex::busy($tablo['ID'])): ?>
							<span class="badge rounded-pill text-bg-warning">занято</span>
						<?php else: ?>
							<span class="badge rounded-pill text-bg-success">свободно</span>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
