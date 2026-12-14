<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo HTML::chars($title); ?> — AdTablo</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f2f4f7;color:#1f2933;font:14px/1.45 "Segoe UI",Arial,sans-serif}
a{color:#0b63b6;text-decoration:none}
a:hover{text-decoration:underline}
.top{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;
	padding:12px 22px;background:#16324f;color:#fff}
.brand{display:flex;align-items:center;gap:12px}
.brand .logo{display:flex;align-items:center;justify-content:center;width:38px;height:38px;
	border-radius:9px;background:#2f80c8;font-weight:700;letter-spacing:.5px}
.brand b{font-size:17px;display:block;line-height:1.2}
.brand small{color:#b9cbe0;font-size:11px;text-transform:uppercase;letter-spacing:.08em}
.badges{display:flex;gap:7px;flex-wrap:wrap}
.badge{display:inline-block;padding:4px 9px;border-radius:20px;font-size:11.5px;font-weight:600;
	background:#e5eaf0;color:#38495c;white-space:nowrap}
.badge.ok{background:#d7f0de;color:#17643a}
.badge.err{background:#fbdada;color:#8b1f1f}
.badge.warn{background:#fbeccb;color:#7a5410}
.badge.info{background:#dbe9f7;color:#154c7d}
.tabs{display:flex;gap:2px;padding:0 22px;background:#fff;border-bottom:1px solid #d8dee7;flex-wrap:wrap}
.tabs a{padding:11px 14px;color:#425466;font-weight:600;font-size:13px;border-bottom:3px solid transparent}
.tabs a:hover{color:#0b63b6;text-decoration:none}
.tabs a.active{color:#0b63b6;border-bottom-color:#2f80c8}
main{max-width:1280px;margin:20px auto 40px;padding:0 22px}
h1{font-size:22px;margin:0 0 4px}
h2{font-size:16px;margin:26px 0 10px}
.sub{color:#67788b;margin:0 0 18px;font-size:13px}
.flash{margin:0 0 16px;padding:11px 14px;border-radius:8px;font-size:13px;border:1px solid transparent}
.flash.success{background:#e4f5e9;border-color:#b7dfc4;color:#17643a}
.flash.error{background:#fdecec;border-color:#f3c2c2;color:#8b1f1f}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;margin-bottom:8px}
.card{background:#fff;border:1px solid #dde3ea;border-radius:10px;padding:14px 16px;
	box-shadow:0 1px 2px rgba(22,50,79,.04)}
.card .label{color:#6b7d90;font-size:11.5px;text-transform:uppercase;letter-spacing:.06em;font-weight:600}
.card .value{font-size:24px;font-weight:700;margin:5px 0 2px}
.card .hint{color:#7c8b9c;font-size:12px}
.card .value.small{font-size:16px;line-height:1.35}
.panel{background:#fff;border:1px solid #dde3ea;border-radius:10px;margin:16px 0;overflow:hidden}
.panel-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;
	padding:12px 16px;background:#f7f9fc;border-bottom:1px solid #e3e9f0}
.panel-head h2{margin:0;font-size:15px}
.panel-body{padding:14px 16px}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th,td{padding:8px 10px;text-align:left;border-bottom:1px solid #e8edf3;vertical-align:top}
th{background:#f7f9fc;color:#55677a;font-size:11.5px;text-transform:uppercase;letter-spacing:.05em}
tr:last-child td{border-bottom:0}
td.mono,th.mono{font-family:Consolas,monospace;font-size:12px}
td.num{text-align:right;white-space:nowrap}
.muted{color:#8797a8}
.err{color:#b23b3b}
.ok{color:#1c7a45}
.nowrap{white-space:nowrap}
.btn{display:inline-block;padding:8px 13px;border-radius:7px;border:1px solid #c6d0dc;background:#fff;
	color:#2d3e50;font-size:13px;font-weight:600;cursor:pointer;line-height:1.2}
.btn:hover{background:#f2f6fb;text-decoration:none}
.btn-primary{background:#2f80c8;border-color:#2f80c8;color:#fff}
.btn-primary:hover{background:#276fae;color:#fff}
.btn-danger{background:#fff;border-color:#e0b4b4;color:#a52c2c}
.btn-danger:hover{background:#fdeeee}
.btn-sm{padding:5px 9px;font-size:12px}
.btn[disabled]{opacity:.5;cursor:not-allowed}
.actions{display:flex;gap:6px;flex-wrap:wrap}
form.inline{display:inline}
.field{margin:0 0 14px}
.field label{display:block;font-weight:600;font-size:12.5px;margin-bottom:5px}
.field .hint{color:#7c8b9c;font-size:12px;margin-top:4px}
input[type=text],input[type=number],input[type=date],input[type=time],select,textarea{
	width:100%;max-width:520px;padding:8px 10px;border:1px solid #c6d0dc;border-radius:7px;
	font:13px/1.4 "Segoe UI",Arial,sans-serif;background:#fff;color:#1f2933}
textarea{min-height:90px;resize:vertical}
input:focus,select:focus,textarea:focus{outline:2px solid #bcd7f1;border-color:#2f80c8}
.row2{display:flex;gap:12px;flex-wrap:wrap}
.row2 .field{flex:1 1 200px}
.check{display:flex;align-items:center;gap:8px;font-weight:600;font-size:13px}
.check input{width:auto}
.errors{margin:0 0 14px;padding:10px 14px;border-radius:8px;background:#fdecec;border:1px solid #f3c2c2;color:#8b1f1f}
.errors ul{margin:0;padding-left:18px}
.pager{display:flex;gap:6px;align-items:center;margin-top:12px;flex-wrap:wrap}
.code{font-family:Consolas,monospace;font-size:12px;background:#f5f7fa;border:1px solid #e1e7ef;
	border-radius:6px;padding:1px 5px}
pre.sql{max-height:420px;overflow:auto;background:#0f2237;color:#d8e6f3;padding:14px;border-radius:8px;font-size:12px}
.empty{padding:18px;text-align:center;color:#8797a8}
footer{max-width:1280px;margin:0 auto 26px;padding:0 22px;color:#8797a8;font-size:11.5px}
@media(max-width:640px){main{padding:0 12px}.tabs{padding:0 12px}.top{padding:10px 12px}}
</style>
</head>
<body>
<header class="top">
	<div class="brand">
		<div class="logo">AT</div>
		<div>
			<b>AdTablo</b>
			<small>менеджер рекламы табло</small>
		</div>
	</div>
	<div class="badges">
		<?php if ( ! $header['installed']): ?>
			<span class="badge err">таблицы не созданы</span>
		<?php endif; ?>
		<?php if ($header['enabled']): ?>
			<span class="badge ok">реклама включена</span>
		<?php else: ?>
			<span class="badge">реклама выключена</span>
		<?php endif; ?>
		<?php if ($header['dry_run']): ?>
			<span class="badge warn">тестовый режим</span>
		<?php endif; ?>
		<?php
		$beat = $header['heartbeat'];
		if ( ! $beat):
		?>
			<span class="badge err">диспетчер не запущен</span>
		<?php elseif ((int) $beat['age'] > 15): ?>
			<span class="badge err">диспетчер: <?php echo (int) $beat['age']; ?> с назад</span>
		<?php else: ?>
			<span class="badge ok">диспетчер работает</span>
		<?php endif; ?>
	</div>
</header>

<nav class="tabs">
	<?php
	$menu = array(
		'index'    => array('adtablo', 'Панель'),
		'messages' => array('adtablo/messages', 'Тексты'),
		'tasks'    => array('adtablo/tasks', 'Расписание'),
		'settings' => array('adtablo/settings', 'Настройки'),
		'log'      => array('adtablo/log', 'Журнал'),
		'test'     => array('adtablo/test', 'Проверка вывода'),
		'install'  => array('adtablo/install', 'Установка'),
	);

	foreach ($menu as $key => $item):
	?>
		<a href="<?php echo URL::site($item[0]); ?>" class="<?php echo ($active === $key) ? 'active' : ''; ?>"><?php echo HTML::chars($item[1]); ?></a>
	<?php endforeach; ?>
</nav>

<main>
	<?php if ($flash): ?>
		<div class="flash <?php echo ($flash['type'] === 'error') ? 'error' : 'success'; ?>">
			<?php echo HTML::chars($flash['text']); ?>
		</div>
	<?php endif; ?>

	<?php echo $content; ?>
</main>

<footer>
	AdTablo v<?php echo HTML::chars($version); ?> · модуль менеджера рекламы для табло ·
	<?php echo date('d.m.Y H:i:s'); ?>
</footer>

<?php if ($active === 'index'): ?>
<script>
setInterval(function () {
	var focused = document.activeElement;
	if (focused && /^(INPUT|TEXTAREA|SELECT)$/.test(focused.tagName)) return;
	location.reload();
}, 15000);
</script>
<?php endif; ?>
</body>
</html>
