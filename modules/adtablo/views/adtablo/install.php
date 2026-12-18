<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1 class="h5 mb-1">Установка модуля</h1>
<p class="small text-body-secondary mb-2">
	Создание таблиц ad_setting, ad_messages, ad_taskList и ad_log в базе СКУД (Firebird/InterBase).
	Установка идемпотентна: существующие объекты не пересоздаются, а уже установленная
	таблица ad_messages дополняется колонками двух строк объявления.
</p>

<?php if ($db_error): ?>
	<div class="alert alert-danger py-2 small mb-2" role="alert">
		<div class="fw-semibold mb-1">Нет подключения к базе данных.</div>
		<?php echo HTML::chars($db_error); ?>
		<div class="mt-2">
			Проверьте ODBC-источник <code>HL</code> и группу подключения
			<code>fb</code> в modules/ver30/config/database.php.
		</div>
	</div>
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

<div class="card mb-2">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-1 py-1 px-2">
		<h2 class="small fw-semibold mb-0">Состояние объектов</h2>
		<?php if ($installed): ?>
			<span class="badge rounded-pill text-bg-success">всё установлено</span>
		<?php else: ?>
			<span class="badge rounded-pill text-bg-danger">требуется установка</span>
		<?php endif; ?>
	</div>
	<div class="card-body p-2">
		<div class="row row-cols-1 row-cols-lg-2 g-2">
			<div class="col">
				<h3 class="small fw-semibold mb-1">Таблицы</h3>
				<div class="table-responsive">
					<table class="table table-sm align-middle small mb-0">
						<tbody>
						<?php foreach ($status['tables'] as $name => $exists): ?>
							<tr>
								<td class="font-monospace small"><?php echo HTML::chars($name); ?></td>
								<td class="text-end">
									<?php if ($exists): ?>
										<span class="badge rounded-pill text-bg-success">есть</span>
									<?php else: ?>
										<span class="badge rounded-pill text-bg-danger">нет</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
			<div class="col">
				<h3 class="small fw-semibold mb-1">Колонки AD_MESSAGES</h3>
				<div class="table-responsive">
					<table class="table table-sm align-middle small mb-0">
						<tbody>
						<?php foreach ($status['columns'] as $name => $exists): ?>
							<tr>
								<td class="font-monospace small"><?php echo HTML::chars($name); ?></td>
								<td class="text-end">
									<?php if ($exists): ?>
										<span class="badge rounded-pill text-bg-success">есть</span>
									<?php else: ?>
										<span class="badge rounded-pill text-bg-danger">нет</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
			<div class="col">
				<h3 class="small fw-semibold mb-1">Генераторы</h3>
				<div class="table-responsive">
					<table class="table table-sm align-middle small mb-0">
						<tbody>
						<?php foreach ($status['generators'] as $name => $exists): ?>
							<tr>
								<td class="font-monospace small"><?php echo HTML::chars($name); ?></td>
								<td class="text-end">
									<?php if ($exists): ?>
										<span class="badge rounded-pill text-bg-success">есть</span>
									<?php else: ?>
										<span class="badge rounded-pill text-bg-danger">нет</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
			<div class="col">
				<h3 class="small fw-semibold mb-1">Триггеры</h3>
				<div class="table-responsive">
					<table class="table table-sm align-middle small mb-0">
						<tbody>
						<?php foreach ($status['triggers'] as $name => $exists): ?>
							<tr>
								<td class="font-monospace small"><?php echo HTML::chars($name); ?></td>
								<td class="text-end">
									<?php if ($exists): ?>
										<span class="badge rounded-pill text-bg-success">есть</span>
									<?php else: ?>
										<span class="badge rounded-pill text-bg-danger">нет</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>

		<form method="post" action="<?php echo URL::site('adtablo/install'); ?>" class="mt-2">
			<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">
			<div class="d-flex flex-wrap align-items-center gap-2">
				<button class="btn btn-sm btn-primary" type="submit" <?php echo $db_error ? 'disabled' : ''; ?>>
					<?php echo $installed ? 'Проверить / дополнить установку' : 'Создать таблицы и демо-данные'; ?>
				</button>
				<span class="small text-body-secondary">
					При первом запуске добавляются тексты и расписание из ТЗ (даты — январь 2027).
					Их можно удалить и заменить своими.
				</span>
			</div>
		</form>
	</div>
</div>

<?php if ( ! empty($results)): ?>
	<div class="card mb-2">
		<div class="card-header py-1 px-2">
			<h2 class="small fw-semibold mb-0">Результат установки</h2>
		</div>
		<div class="table-responsive">
			<table class="table table-sm table-hover align-middle small mb-0">
				<thead>
				<tr>
					<th scope="col" style="width:340px">Объект</th>
					<th scope="col" style="width:120px">Статус</th>
					<th scope="col">Сообщение</th>
				</tr>
				</thead>
				<tbody>
				<?php foreach ($results as $row): ?>
					<tr>
						<td class="font-monospace small"><?php echo HTML::chars($row['sql']); ?></td>
						<td>
							<?php if ($row['status'] === 'error'): ?>
								<span class="badge rounded-pill text-bg-danger">ошибка</span>
							<?php elseif ($row['status'] === 'skip'): ?>
								<span class="badge rounded-pill text-bg-secondary">пропущено</span>
							<?php else: ?>
								<span class="badge rounded-pill text-bg-success">ок</span>
							<?php endif; ?>
						</td>
						<td class="<?php echo ($row['status'] === 'error') ? 'text-danger' : 'text-body-secondary'; ?>">
							<?php echo HTML::chars($row['message']); ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
<?php endif; ?>

<div class="card mb-2">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-1 py-1 px-2">
		<h2 class="small fw-semibold mb-0">SQL-скрипт</h2>
		<code class="small text-body-secondary"><?php echo HTML::chars($sql_path); ?></code>
	</div>
	<div class="card-body p-2">
		<p class="small text-body-secondary mt-0 mb-2">
			Тот же скрипт можно выполнить в isql (Firebird/InterBase). Скрипт создаёт только структуру;
			демонстрационные русские тексты добавляет страница установки, чтобы не зависеть от кодировки файла.
		</p>
		<details>
			<summary class="text-primary fw-semibold" style="cursor:pointer">Показать текст скрипта</summary>
			<pre class="adtablo-pre bg-dark text-light p-2 rounded-2 small mt-2 mb-0"><?php echo HTML::chars($sql_text); ?></pre>
		</details>
	</div>
</div>
