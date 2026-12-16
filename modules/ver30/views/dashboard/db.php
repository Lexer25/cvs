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
	$dsn_note .= '<br><span style="color:#a94442;">'.HTML::chars($info['error']).'</span>';
}

// состояние подключения
if ($check['ok'])
{
	$state = '<span style="color:#166534;font-weight:600;">подключено</span>';

	if ($check['ms'] > 0)
	{
		$state .= ' ('.$check['ms'].' мс)';
	}

	if ($check['warning'] !== '')
	{
		$state .= '<br><small>проверочный запрос: '.HTML::chars($short($check['warning'])).'</small>';
	}
}
else
{
	$state = '<span style="color:#991b1b;font-weight:600;">нет подключения</span>';

	if ($check['error'] !== '')
	{
		$state .= '<br><small style="color:#991b1b;">'.HTML::chars($short($check['error'])).'</small>';
	}
}

// наличие таблицы настроек HL_SETTING
$table      = Arr::get($check, 'table', array());
$table_name = Arr::get($table, 'name', DbInfo::SETTING_TABLE);

if (Arr::get($table, 'ok'))
{
	$table_state = '<span style="color:#166534;font-weight:600;">всё ОК</span>';
	$table_note  = 'таблица '.HTML::chars($table_name).' есть в базе данных';
}
else
{
	$table_state = '<span style="color:#991b1b;font-weight:600;">не ОК</span>';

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
<div class="cvs-card">
	<div class="cvs-card-head">
		<h2>Подключение к базе данных</h2>
	</div>
	<div class="cvs-card-body">
		<table class="cvs-table">
			<tr>
				<th>Параметр</th>
				<th>Значение</th>
				<th>Описание</th>
			</tr>
			<tr>
				<td>Имя DSN</td>
				<td class="cvs-val"><?php echo HTML::chars($dsn_name); ?></td>
				<td class="cvs-note"><?php echo $dsn_note; ?></td>
			</tr>
			<tr>
				<td>IP-адрес</td>
				<td class="cvs-val"><?php echo HTML::chars($ip); ?></td>
				<td class="cvs-note">адрес сервера базы данных (параметр Server источника данных)</td>
			</tr>
			<tr>
				<td>Путь к БД</td>
				<td class="cvs-val"><?php echo HTML::chars($path); ?></td>
				<td class="cvs-note">файл базы данных на сервере (параметр Database источника данных)</td>
			</tr>
			<tr>
				<td>Состояние</td>
				<td class="cvs-val"><?php echo $state; ?></td>
				<td class="cvs-note">результат проверки подключения при загрузке страницы</td>
			</tr>
			<tr>
				<td>Таблица <?php echo HTML::chars($table_name); ?></td>
				<td class="cvs-val"><?php echo $table_state; ?></td>
				<td class="cvs-note"><?php echo $table_note; ?></td>
			</tr>
		</table>
	</div>
</div>
