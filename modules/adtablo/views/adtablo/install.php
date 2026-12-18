<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1>Установка модуля</h1>
<p class="sub">
	Создание таблиц ad_setting, ad_messages, ad_taskList и ad_log в базе СКУД (Firebird/InterBase).
	Установка идемпотентна: существующие объекты не пересоздаются, а уже установленная
	таблица ad_messages дополняется колонками двух строк объявления.
</p>

<?php if ($db_error): ?>
	<div class="errors">
		<b>Нет подключения к базе данных.</b><br>
		<?php echo HTML::chars($db_error); ?>
		<div class="hint" style="margin-top:6px">
			Проверьте ODBC-источник <span class="code">HL</span> и группу подключения
			<span class="code">fb</span> в modules/ver30/config/database.php.
		</div>
	</div>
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

<div class="panel">
	<div class="panel-head">
		<h2>Состояние объектов</h2>
		<?php if ($installed): ?>
			<span class="badge ok">всё установлено</span>
		<?php else: ?>
			<span class="badge err">требуется установка</span>
		<?php endif; ?>
	</div>
	<div class="panel-body">
		<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
			<div>
				<h2 style="margin-top:0">Таблицы</h2>
				<table>
					<tbody>
					<?php foreach ($status['tables'] as $name => $exists): ?>
						<tr>
							<td class="mono"><?php echo HTML::chars($name); ?></td>
							<td>
								<?php if ($exists): ?>
									<span class="badge ok">есть</span>
								<?php else: ?>
									<span class="badge err">нет</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div>
				<h2 style="margin-top:0">Колонки AD_MESSAGES</h2>
				<table>
					<tbody>
					<?php foreach ($status['columns'] as $name => $exists): ?>
						<tr>
							<td class="mono"><?php echo HTML::chars($name); ?></td>
							<td>
								<?php if ($exists): ?>
									<span class="badge ok">есть</span>
								<?php else: ?>
									<span class="badge err">нет</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div>
				<h2 style="margin-top:0">Генераторы</h2>
				<table>
					<tbody>
					<?php foreach ($status['generators'] as $name => $exists): ?>
						<tr>
							<td class="mono"><?php echo HTML::chars($name); ?></td>
							<td>
								<?php if ($exists): ?>
									<span class="badge ok">есть</span>
								<?php else: ?>
									<span class="badge err">нет</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div>
				<h2 style="margin-top:0">Триггеры</h2>
				<table>
					<tbody>
					<?php foreach ($status['triggers'] as $name => $exists): ?>
						<tr>
							<td class="mono"><?php echo HTML::chars($name); ?></td>
							<td>
								<?php if ($exists): ?>
									<span class="badge ok">есть</span>
								<?php else: ?>
									<span class="badge err">нет</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<form method="post" action="<?php echo URL::site('adtablo/install'); ?>" style="margin-top:16px">
			<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
			<button class="btn btn-primary" type="submit" <?php echo $db_error ? 'disabled' : ''; ?>>
				<?php echo $installed ? 'Проверить / дополнить установку' : 'Создать таблицы и демо-данные'; ?>
			</button>
		</form>

		<div class="hint" style="margin-top:8px">
			При первом запуске добавляются тексты и расписание из ТЗ (даты — январь 2027).
			Их можно удалить и заменить своими.
		</div>
	</div>
</div>

<?php if ( ! empty($results)): ?>
	<div class="panel">
		<div class="panel-head">
			<h2>Результат установки</h2>
		</div>
		<div class="table-wrap">
			<table>
				<thead>
				<tr><th style="width:340px">Объект</th><th style="width:120px">Статус</th><th>Сообщение</th></tr>
				</thead>
				<tbody>
				<?php foreach ($results as $row): ?>
					<tr>
						<td class="mono"><?php echo HTML::chars($row['sql']); ?></td>
						<td>
							<?php if ($row['status'] === 'error'): ?>
								<span class="badge err">ошибка</span>
							<?php elseif ($row['status'] === 'skip'): ?>
								<span class="badge">пропущено</span>
							<?php else: ?>
								<span class="badge ok">ок</span>
							<?php endif; ?>
						</td>
						<td class="<?php echo ($row['status'] === 'error') ? 'err' : 'muted'; ?>">
							<?php echo HTML::chars($row['message']); ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
<?php endif; ?>

<div class="panel">
	<div class="panel-head">
		<h2>SQL-скрипт</h2>
		<span class="muted mono"><?php echo HTML::chars($sql_path); ?></span>
	</div>
	<div class="panel-body">
		<p class="muted" style="margin-top:0">
			Тот же скрипт можно выполнить в isql (Firebird/InterBase). Скрипт создаёт только структуру;
			демонстрационные русские тексты добавляет страница установки, чтобы не зависеть от кодировки файла.
		</p>
		<details>
			<summary style="cursor:pointer;color:#0b63b6;font-weight:600">Показать текст скрипта</summary>
			<pre class="sql"><?php echo HTML::chars($sql_text); ?></pre>
		</details>
	</div>
</div>
