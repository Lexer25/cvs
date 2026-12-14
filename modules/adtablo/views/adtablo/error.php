<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1>Ошибка</h1>
<div class="panel">
	<div class="panel-body">
		<p><?php echo HTML::chars($message); ?></p>
		<p class="muted">
			Если ошибка связана с базой данных, проверьте ODBC-источник HL и
			<a href="<?php echo URL::site('adtablo/install'); ?>">страницу установки</a>.
		</p>
	</div>
</div>
