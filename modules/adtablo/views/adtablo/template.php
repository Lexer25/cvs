<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo HTML::chars($title); ?> — AdTablo</title>
<link rel="stylesheet" href="<?php echo URL::site('static/css/bootstrap.min.css', NULL, FALSE); ?>">
<style>
.adtablo-wrap{max-width:1280px}
.adtablo-pre{max-height:420px;overflow:auto}
.tablo-line-text{white-space:pre-wrap;overflow-wrap:anywhere;word-break:break-word}
</style>
</head>
<body class="bg-body-tertiary">
<header class="text-bg-dark py-2">
	<div class="container-fluid px-3 px-lg-4 adtablo-wrap">
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="d-flex align-items-center gap-2">
				<div class="bg-primary text-white rounded-2 fw-bold px-2 py-1 lh-1">AT</div>
				<div class="fw-bold lh-1">AdTablo</div>
				<div class="small text-white-50 text-uppercase lh-1 d-none d-sm-block">менеджер рекламы табло</div>
			</div>
			<div class="d-flex flex-wrap gap-1">
				<?php if ( ! $header['installed']): ?>
					<span class="badge rounded-pill text-bg-danger">таблицы не созданы</span>
				<?php endif; ?>
				<?php if ($header['enabled']): ?>
					<span class="badge rounded-pill text-bg-success">реклама включена</span>
				<?php else: ?>
					<span class="badge rounded-pill text-bg-secondary">реклама выключена</span>
				<?php endif; ?>
				<?php if ($header['dry_run']): ?>
					<span class="badge rounded-pill text-bg-warning">тестовый режим</span>
				<?php endif; ?>
				<?php
				$beat = $header['heartbeat'];
				if ( ! $beat):
				?>
					<span class="badge rounded-pill text-bg-danger">диспетчер не запущен</span>
				<?php elseif ((int) $beat['age'] > 15): ?>
					<span class="badge rounded-pill text-bg-danger">диспетчер: <?php echo (int) $beat['age']; ?> с назад</span>
				<?php else: ?>
					<span class="badge rounded-pill text-bg-success">диспетчер работает</span>
				<?php endif; ?>
			</div>
		</div>
	</div>
</header>

<nav class="bg-body border-bottom">
	<div class="container-fluid px-3 px-lg-4 adtablo-wrap">
		<ul class="nav nav-underline flex-nowrap overflow-auto small gap-1">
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
				<li class="nav-item">
					<a class="nav-link py-1 px-2 text-nowrap<?php echo ($active === $key) ? ' active' : ''; ?>"
					   href="<?php echo URL::site($item[0]); ?>"<?php echo ($active === $key) ? ' aria-current="page"' : ''; ?>>
						<?php echo HTML::chars($item[1]); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</nav>

<main class="container-fluid px-3 px-lg-4 py-2 adtablo-wrap">
	<?php if ($flash): ?>
		<div class="alert alert-<?php echo ($flash['type'] === 'error') ? 'danger' : 'success'; ?> py-2 small mb-2" role="alert">
			<?php echo HTML::chars($flash['text']); ?>
		</div>
	<?php endif; ?>

	<?php echo $content; ?>
</main>

<footer class="container-fluid px-3 px-lg-4 pb-2 adtablo-wrap">
	<div class="small text-body-secondary">
		AdTablo v<?php echo HTML::chars($version); ?> · модуль менеджера рекламы для табло ·
		<?php echo date('d.m.Y H:i:s'); ?>
	</div>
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
