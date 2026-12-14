<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1><?php echo $values['ID'] ? 'Текст #'.(int) $values['ID'] : 'Новый текст'; ?></h1>
<p class="sub">Таблица ad_messages. Текст передаётся на табло в кодировке WIN1251.</p>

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
	<div class="panel-body">
		<form method="post" action="<?php echo URL::site('adtablo/message'.($values['ID'] ? '/'.(int) $values['ID'] : '')); ?>">
			<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">

			<div class="field">
				<label for="text">Текст</label>
				<textarea id="text" name="text" maxlength="500" required><?php echo HTML::chars($values['TEXT']); ?></textarea>
				<div class="hint">
					Подстановки: <span class="code">%date</span> — текущая дата,
					<span class="code">%time</span> — текущее время.
					Ограничение: <?php echo (int) Kohana::$config->load('adtablo')->get('max_text_length', 240); ?> байт.
				</div>
			</div>

			<div class="field">
				<label for="params">Параметры текста</label>
				<input id="params" type="text" name="params" value="<?php echo HTML::chars($values['PARAMS']); ?>" placeholder="{color:#ffffff}">
				<div class="hint">Необязательно. Передаются перед текстом, например цвет бегущей строки.</div>
			</div>

			<div class="panel" style="margin:0 0 16px;background:#f7f9fc">
				<div class="panel-body">
					<div class="label" style="color:#6b7d90;font-size:11.5px;text-transform:uppercase;font-weight:600">Пример</div>
					<div id="preview" style="font-size:15px;margin-top:6px;word-break:break-word"></div>
				</div>
			</div>

			<div class="actions">
				<button class="btn btn-primary" type="submit">Сохранить</button>
				<a class="btn" href="<?php echo URL::site('adtablo/messages'); ?>">Отмена</a>
			</div>
		</form>
	</div>
</div>

<script>
(function () {
	var text = document.getElementById('text');
	var params = document.getElementById('params');
	var preview = document.getElementById('preview');

	function pad(n) { return (n < 10 ? '0' : '') + n; }

	function render() {
		var now = new Date();
		var date = pad(now.getDate()) + '.' + pad(now.getMonth() + 1) + '.' + now.getFullYear();
		var time = pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
		var value = text.value.replace(/%date/g, date).replace(/%time/g, time).replace(/\$time/g, time);
		preview.textContent = (params.value || '') + value;
	}

	text.addEventListener('input', render);
	params.addEventListener('input', render);
	render();
})();
</script>
