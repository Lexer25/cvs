<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1 class="h5 mb-1">Ошибка</h1>
<div class="alert alert-danger py-2 small mb-2" role="alert">
	<?php echo HTML::chars($message); ?>
</div>
<div class="card mb-2">
	<div class="card-body p-2">
		<p class="small mb-0">
			Если ошибка связана с базой данных, проверьте ODBC-источник HL и
			<a href="<?php echo URL::site('adtablo/install'); ?>">страницу установки</a>.
		</p>
	</div>
</div>
