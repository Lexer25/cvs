<?php defined('SYSPATH') or die('No direct script access.'); ?>
<?php
$rows  = Arr::get($gate_info, 'rows', array());
$error = (string) Arr::get($gate_info, 'error', '');

// пустое значение показываем прочерком
$value = function ($text) {
	$text = trim((string) $text);
	return ($text === '') ? '—' : $text;
};

// IP-адрес выводим ссылкой http://<IP> в новой вкладке
$ip_link = function ($text) {
	$ip = trim((string) $text);

	if ($ip === '')
		return '—';

	if ( ! filter_var($ip, FILTER_VALIDATE_IP))
		return HTML::chars($ip);

	$url = 'http://'.$ip;

	return '<a href="'.HTML::chars($url).'" target="_blank" rel="noopener noreferrer">'.HTML::chars($ip).'</a>';
};
?>
<div class="card mb-2">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-1 py-1 px-2">
		<h2 class="small fw-semibold mb-0">IP и порт табло, IP и порт ворот</h2>
		<span class="font-monospace small text-body-secondary" title="Таблица HL_PARAM">HL_PARAM</span>
	</div>
	<?php if ($error !== ''): ?>
		<div class="card-body p-2 small">
			<span class="text-danger fw-semibold">Не удалось прочитать таблицу HL_PARAM</span><br>
			<span class="text-danger"><?php echo HTML::chars($error); ?></span>
		</div>
	<?php elseif (empty($rows)): ?>
		<div class="card-body p-2 small text-body-secondary">В таблице HL_PARAM нет записей.</div>
	<?php else: ?>
		<div class="table-responsive">
			<table class="table table-sm table-hover align-middle small mb-0">
				<thead>
				<tr>
					<th scope="col">ID</th>
					<th scope="col">Ворота</th>
					<th scope="col">IP табло</th>
					<th scope="col">Порт табло</th>
					<th scope="col">IP ворот</th>
					<th scope="col">Порт ворот</th>
				</tr>
				</thead>
				<tbody>
				<?php foreach ($rows as $row): ?>
					<tr>
						<td class="text-nowrap"><?php echo HTML::chars($row['id']); ?></td>
						<td>
							<?php echo HTML::chars($row['name']); ?>
							<?php if ($row['is_enter'] === '1'): ?>
								<span class="badge text-bg-success fw-normal">въезд</span>
							<?php elseif ($row['is_enter'] === '0'): ?>
								<span class="badge text-bg-secondary fw-normal">выезд</span>
							<?php endif; ?>
						</td>
						<td class="text-nowrap"><?php echo $ip_link($row['tablo_ip']); ?></td>
						<td class="text-nowrap"><?php echo HTML::chars($value($row['tablo_port'])); ?></td>
						<td class="text-nowrap"><?php echo $ip_link($row['box_ip']); ?></td>
						<td class="text-nowrap"><?php echo HTML::chars($value($row['box_port'])); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
