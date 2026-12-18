<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1>Настройки</h1>
<p class="sub">
	Таблица ad_config / AD_SETTING. Параметры применяются диспетчером в течение одного периода опроса.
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
		<form method="post" action="<?php echo URL::site('adtablo/settings'); ?>">
			<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">

			<table>
				<thead>
				<tr>
					<th style="width:260px">Параметр</th>
					<th style="width:200px">Значение</th>
					<th>Описание</th>
				</tr>
				</thead>
				<tbody>
				<?php foreach ($definitions as $name => $definition): ?>
					<tr>
						<td>
							<b><?php echo HTML::chars($definition['label']); ?></b>
							<div class="muted mono" style="font-size:11px"><?php echo HTML::chars($name); ?></div>
						</td>
						<td>
							<?php if ($definition['type'] === 'bool'): ?>
								<label class="check">
									<input type="hidden" name="<?php echo HTML::chars($name); ?>" value="0">
									<input type="checkbox" name="<?php echo HTML::chars($name); ?>" value="1"
										<?php echo ((int) $definition['value']) ? 'checked' : ''; ?>>
									включено
								</label>
							<?php elseif ($definition['type'] === 'int'): ?>
								<input type="number" name="<?php echo HTML::chars($name); ?>"
									   value="<?php echo HTML::chars($definition['value']); ?>"
									   min="<?php echo isset($definition['min']) ? (int) $definition['min'] : 0; ?>"
									   max="<?php echo isset($definition['max']) ? (int) $definition['max'] : 999999; ?>">
							<?php elseif ($definition['type'] === 'select'): ?>
								<select name="<?php echo HTML::chars($name); ?>">
									<?php foreach ($definition['options'] as $option_value => $option_label): ?>
										<option value="<?php echo HTML::chars($option_value); ?>"
											<?php echo ((string) $definition['value'] === (string) $option_value) ? 'selected' : ''; ?>>
											<?php echo HTML::chars($option_label); ?>
										</option>
									<?php endforeach; ?>
								</select>
							<?php else: ?>
								<input type="text" name="<?php echo HTML::chars($name); ?>"
									   value="<?php echo HTML::chars($definition['value']); ?>">
							<?php endif; ?>
						</td>
						<td class="muted"><?php echo HTML::chars($definition['hint']); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( ! empty($other)): ?>
				<h2>Прочие параметры</h2>
				<table>
					<thead>
					<tr><th style="width:260px">Имя</th><th>Значение</th></tr>
					</thead>
					<tbody>
					<?php foreach ($other as $name => $value): ?>
						<tr>
							<td class="mono"><?php echo HTML::chars($name); ?></td>
							<td><input type="text" name="other[<?php echo HTML::chars($name); ?>]" value="<?php echo HTML::chars($value); ?>"></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<h2>Добавить параметр</h2>
			<div class="row2">
				<div class="field">
					<label for="new_name">Имя</label>
					<input id="new_name" type="text" name="new_name" maxlength="64" placeholder="Например, RetryTimeout">
				</div>
				<div class="field">
					<label for="new_value">Значение</label>
					<input id="new_value" type="text" name="new_value" maxlength="255">
				</div>
			</div>

			<div class="actions">
				<button class="btn btn-primary" type="submit">Сохранить настройки</button>
				<a class="btn" href="<?php echo URL::site('adtablo'); ?>">На панель</a>
			</div>
		</form>
	</div>
</div>
