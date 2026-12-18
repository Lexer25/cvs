<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1 class="h5 mb-1">Настройки</h1>
<p class="small text-body-secondary mb-2">
	Таблица ad_config / AD_SETTING. Параметры применяются диспетчером в течение одного периода опроса.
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

<form method="post" action="<?php echo URL::site('adtablo/settings'); ?>">
	<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">

	<div class="card mb-2">
		<div class="card-header py-1 px-2">
			<h2 class="small fw-semibold mb-0">Параметры</h2>
		</div>
		<div class="table-responsive">
			<table class="table table-sm table-hover align-middle small mb-0">
				<thead>
				<tr>
					<th scope="col" style="width:230px">Параметр</th>
					<th scope="col" style="width:190px">Значение</th>
					<th scope="col">Описание</th>
				</tr>
				</thead>
				<tbody>
				<?php foreach ($definitions as $name => $definition): ?>
					<?php $field_id = 'setting_'.HTML::chars($name); ?>
					<tr>
						<td>
							<label class="form-label small fw-semibold mb-0" for="<?php echo $field_id; ?>">
								<?php echo HTML::chars($definition['label']); ?>
							</label>
							<div class="font-monospace small text-body-secondary"><?php echo HTML::chars($name); ?></div>
						</td>
						<td>
							<?php if ($definition['type'] === 'bool'): ?>
								<input type="hidden" name="<?php echo HTML::chars($name); ?>" value="0">
								<div class="form-check form-switch mb-0">
									<input class="form-check-input" type="checkbox" role="switch"
										   id="<?php echo $field_id; ?>"
										   name="<?php echo HTML::chars($name); ?>" value="1"
										<?php echo ((int) $definition['value']) ? 'checked' : ''; ?>>
									<label class="form-check-label small" for="<?php echo $field_id; ?>">включено</label>
								</div>
							<?php elseif ($definition['type'] === 'int'): ?>
								<input type="number" class="form-control form-control-sm"
									   id="<?php echo $field_id; ?>"
									   name="<?php echo HTML::chars($name); ?>"
									   value="<?php echo HTML::chars($definition['value']); ?>"
									   min="<?php echo isset($definition['min']) ? (int) $definition['min'] : 0; ?>"
									   max="<?php echo isset($definition['max']) ? (int) $definition['max'] : 999999; ?>">
							<?php elseif ($definition['type'] === 'select'): ?>
								<select class="form-select form-select-sm"
										id="<?php echo $field_id; ?>"
										name="<?php echo HTML::chars($name); ?>">
									<?php foreach ($definition['options'] as $option_value => $option_label): ?>
										<option value="<?php echo HTML::chars($option_value); ?>"
											<?php echo ((string) $definition['value'] === (string) $option_value) ? 'selected' : ''; ?>>
											<?php echo HTML::chars($option_label); ?>
										</option>
									<?php endforeach; ?>
								</select>
							<?php else: ?>
								<input type="text" class="form-control form-control-sm"
									   id="<?php echo $field_id; ?>"
									   name="<?php echo HTML::chars($name); ?>"
									   value="<?php echo HTML::chars($definition['value']); ?>">
							<?php endif; ?>
						</td>
						<td class="text-body-secondary"><?php echo HTML::chars($definition['hint']); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<?php if ( ! empty($other)): ?>
			<div class="border-top px-2 py-1 small fw-semibold bg-body-tertiary">Прочие параметры</div>
			<div class="table-responsive">
				<table class="table table-sm align-middle small mb-0">
					<tbody>
					<?php foreach ($other as $name => $value): ?>
						<tr>
							<td class="font-monospace small" style="width:230px"><?php echo HTML::chars($name); ?></td>
							<td>
								<input type="text" class="form-control form-control-sm"
									   name="other[<?php echo HTML::chars($name); ?>]"
									   aria-label="<?php echo HTML::chars($name); ?>"
									   value="<?php echo HTML::chars($value); ?>">
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<div class="border-top px-2 py-1 small fw-semibold bg-body-tertiary">Добавить параметр</div>
		<div class="p-2">
			<div class="row g-2">
				<div class="col-sm-6">
					<label for="new_name" class="form-label small mb-1">Имя</label>
					<input id="new_name" type="text" name="new_name" class="form-control form-control-sm" maxlength="64" placeholder="Например, RetryTimeout">
				</div>
				<div class="col-sm-6">
					<label for="new_value" class="form-label small mb-1">Значение</label>
					<input id="new_value" type="text" name="new_value" class="form-control form-control-sm" maxlength="255">
				</div>
			</div>
		</div>
	</div>

	<div class="d-flex flex-wrap gap-1">
		<button class="btn btn-sm btn-primary" type="submit">Сохранить настройки</button>
		<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo'); ?>">На панель</a>
	</div>
</form>
