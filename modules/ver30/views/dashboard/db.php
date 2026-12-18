<?php defined('SYSPATH') or die('No direct script access.'); ?>
<?php
$dsn_name = ($info['dsn_name'] !== '') ? $info['dsn_name'] : '—';
$ip       = ($info['ip'] !== '') ? $info['ip'] : '—';
$path     = ($info['path'] !== '') ? $info['path'] : '—';

// описание источника данных
$dsn_note = 'имя источника данных ODBC (строка подключения '.HTML::chars($info['dsn']).'). ДОлжна быть SDUO.';

if ($info['driver'] !== '')
{
	$dsn_note .= ', драйвер '.HTML::chars(basename($info['driver']));
}

if ($info['error'] !== '')
{
	$dsn_note .= '<br><span class="text-danger">'.HTML::chars($info['error']).'</span>';
}

// состояние подключения
if ($check['ok'])
{
	$state = '<span class="text-success fw-semibold">подключено</span>';

	if ($check['ms'] > 0)
	{
		$state .= ' ('.$check['ms'].' мс)';
	}

	if ($check['warning'] !== '')
	{
		$state .= '<br><small class="text-body-secondary">проверочный запрос: '.HTML::chars($short($check['warning'])).'</small>';
	}
}
else
{
	$state = '<span class="text-danger fw-semibold">нет подключения</span>';

	if ($check['error'] !== '')
	{
		$state .= '<br><small class="text-danger">'.HTML::chars($short($check['error'])).'</small>';
	}
}

// наличие таблицы настроек HL_SETTING
$table      = Arr::get($check, 'table', array());
$table_name = Arr::get($table, 'name', DbInfo::SETTING_TABLE);

if (Arr::get($table, 'ok'))
{
	$table_state = '<span class="text-success fw-semibold">всё ОК</span>';
	$table_note  = 'таблица '.HTML::chars($table_name).' есть в базе данных';
}
else
{
	$table_state = '<span class="text-danger fw-semibold">не ОК</span>';

	if ($check['ok'])
	{
		$table_error = (string) Arr::get($table, 'error');

		// драйвер сообщает об отсутствии таблицы разными словами
		if (preg_match('/Table unknown|no such table|Base table or view not found/i', $table_error))
		{
			$table_note = 'таблица '.HTML::chars($table_name).' не найдена в базе данных';
		}
		else
		{
			$table_note = 'таблица '.HTML::chars($table_name).' недоступна';

			if ($table_error !== '')
			{
				$table_note .= ': '.HTML::chars($short($table_error));
			}
		}
	}
	else
	{
		$table_note = 'проверка не выполнена: нет подключения к базе данных';
	}
}
?>
<div class="card mb-2">
	<div class="card-header py-1 px-2">
		<h2 class="small fw-semibold mb-0">Подключение к базе данных</h2>
	</div>
	<div class="table-responsive">
		<table class="table table-sm table-hover align-middle small mb-0">
			<thead>
			<tr>
				<th scope="col">Параметр</th>
				<th scope="col">Значение</th>
				<th scope="col">Описание</th>
			</tr>
			</thead>
			<tbody>
			<tr>
				<td class="text-nowrap">Имя DSN</td>
				<td class="fw-semibold text-nowrap"><?php echo HTML::chars($dsn_name); ?></td>
				<td class="small text-body-secondary"><?php echo $dsn_note; ?></td>
			</tr>
			<tr>
				<td class="text-nowrap">IP-адрес</td>
				<td class="fw-semibold text-nowrap"><?php echo HTML::chars($ip); ?></td>
				<td class="small text-body-secondary">адрес сервера базы данных (параметр Server источника данных)</td>
			</tr>
			<tr>
				<td class="text-nowrap">Путь к БД</td>
				<td class="fw-semibold text-nowrap"><?php echo HTML::chars($path); ?></td>
				<td class="small text-body-secondary">файл базы данных на сервере (параметр Database источника данных)</td>
			</tr>
			<tr>
				<td class="text-nowrap">Состояние</td>
				<td class="fw-semibold"><?php echo $state; ?></td>
				<td class="small text-body-secondary">результат проверки подключения при загрузке страницы</td>
			</tr>
			<tr>
				<td class="text-nowrap">Таблица <?php echo HTML::chars($table_name); ?></td>
				<td class="fw-semibold"><?php echo $table_state; ?></td>
				<td class="small text-body-secondary"><?php echo $table_note; ?></td>
			</tr>
			</tbody>
		</table>
	</div>
</div>
