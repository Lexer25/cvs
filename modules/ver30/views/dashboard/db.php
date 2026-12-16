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
	$state = '<span style="color:#3c763d;font-weight:bold;">подключено</span>';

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
	$state = '<span style="color:#a94442;font-weight:bold;">нет подключения</span>';

	if ($check['error'] !== '')
	{
		$state .= '<br><small style="color:#a94442;">'.HTML::chars($short($check['error'])).'</small>';
	}
}

// наличие таблицы настроек HL_SETTING
$table      = Arr::get($check, 'table', array());
$table_name = Arr::get($table, 'name', DbInfo::SETTING_TABLE);

if (Arr::get($table, 'ok'))
{
	$table_state = '<span style="color:#3c763d;font-weight:bold;">всё ОК</span>';
	$table_note  = 'таблица '.HTML::chars($table_name).' есть в базе данных';
}
else
{
	$table_state = '<span style="color:#a94442;font-weight:bold;">не ОК</span>';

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
<p><b>Подключение к базе данных</b></p>
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;margin-bottom:15px;">
	<tr>
		<th align="left">Параметр</th>
		<th align="left">Значение</th>
		<th align="left">Описание</th>
	</tr>
	<tr>
		<td>Имя DSN</td>
		<td><?php echo HTML::chars($dsn_name); ?></td>
		<td><?php echo $dsn_note; ?></td>
	</tr>
	<tr>
		<td>IP-адрес</td>
		<td><?php echo HTML::chars($ip); ?></td>
		<td>адрес сервера базы данных (параметр Server источника данных)</td>
	</tr>
	<tr>
		<td>Путь к базе данных</td>
		<td><?php echo HTML::chars($path); ?></td>
		<td>файл базы данных на сервере (параметр Database источника данных)</td>
	</tr>
	<tr>
		<td>Состояние подключения</td>
		<td><?php echo $state; ?></td>
		<td>результат проверки подключения при загрузке страницы</td>
	</tr>
	<tr>
		<td>Таблица <?php echo HTML::chars($table_name); ?></td>
		<td><?php echo $table_state; ?></td>
		<td><?php echo $table_note; ?></td>
	</tr>
</table>
