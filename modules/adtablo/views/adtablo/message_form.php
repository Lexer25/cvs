<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1><?php echo $values['ID'] ? 'Текст #'.(int) $values['ID'] : 'Новый текст'; ?></h1>
<p class="sub">
	Таблица ad_messages. Объявление состоит из двух строк: верхней и нижней.
	У каждой строки свой текст и свои параметры (режим вывода fixed / scroll).
	Текст передаётся на табло в кодировке WIN1251.
</p>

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

			<h2 style="margin-top:0">Верхняя строка</h2>
			<div class="field">
				<label for="top_text">Текст верхней строки</label>
				<textarea id="top_text" name="top_text" maxlength="500"><?php echo HTML::chars($values['TOP_TEXT']); ?></textarea>
				<div class="hint">
					Например, номер телефона. Подстановки: <span class="code">%date</span> — текущая дата,
					<span class="code">%time</span> — текущее время.
					Ограничение: <?php echo (int) Kohana::$config->load('adtablo')->get('max_text_length', 240); ?> байт.
				</div>
			</div>

			<div class="row2">
				<div class="field">
					<label for="top_mode">Параметры верхней строки</label>
					<select id="top_mode" name="top_mode">
						<?php foreach ($modes as $mode => $definition): ?>
							<option value="<?php echo HTML::chars($mode); ?>" <?php echo ($values['TOP_MODE'] === $mode) ? 'selected' : ''; ?>>
								<?php echo HTML::chars($definition['label']); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<div class="hint"><span class="code">fixed</span> — фиксированная надпись, <span class="code">scroll</span> — бегущая строка.</div>
				</div>
				<div class="field">
					<label for="top_format">Оформление верхней строки</label>
					<input id="top_format" type="text" name="top_format" value="<?php echo HTML::chars($values['TOP_FORMAT']); ?>" placeholder="{color:#ffffff}">
					<div class="hint">Необязательно. Передаётся перед текстом строки.</div>
				</div>
			</div>

			<h2>Нижняя строка</h2>
			<div class="field">
				<label for="bottom_text">Текст нижней строки</label>
				<textarea id="bottom_text" name="bottom_text" maxlength="500"><?php echo HTML::chars($values['BOTTOM_TEXT']); ?></textarea>
				<div class="hint">
					Например, рекламный текст. Подстановки: <span class="code">%date</span>,
					<span class="code">%time</span>. Ограничение: <?php echo (int) Kohana::$config->load('adtablo')->get('max_text_length', 240); ?> байт.
				</div>
			</div>

			<div class="row2">
				<div class="field">
					<label for="bottom_mode">Параметры нижней строки</label>
					<select id="bottom_mode" name="bottom_mode">
						<?php foreach ($modes as $mode => $definition): ?>
							<option value="<?php echo HTML::chars($mode); ?>" <?php echo ($values['BOTTOM_MODE'] === $mode) ? 'selected' : ''; ?>>
								<?php echo HTML::chars($definition['label']); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<div class="hint"><span class="code">fixed</span> — фиксированная надпись, <span class="code">scroll</span> — бегущая строка.</div>
				</div>
				<div class="field">
					<label for="bottom_format">Оформление нижней строки</label>
					<input id="bottom_format" type="text" name="bottom_format" value="<?php echo HTML::chars($values['BOTTOM_FORMAT']); ?>" placeholder="{color:#ffffff}">
					<div class="hint">Необязательно. Например, цвет бегущей строки.</div>
				</div>
			</div>

			<div class="panel" style="margin:0 0 16px;background:#f7f9fc">
				<div class="panel-body">
					<div class="label" style="color:#6b7d90;font-size:11.5px;text-transform:uppercase;font-weight:600">Пример вывода</div>
					<div style="font-size:15px;margin-top:6px;word-break:break-word">
						<div id="preview_top"></div>
						<div id="preview_bottom"></div>
					</div>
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
	var topText = document.getElementById('top_text');
	var topFormat = document.getElementById('top_format');
	var bottomText = document.getElementById('bottom_text');
	var bottomFormat = document.getElementById('bottom_format');
	var topPreview = document.getElementById('preview_top');
	var bottomPreview = document.getElementById('preview_bottom');

	function pad(n) { return (n < 10 ? '0' : '') + n; }

	function renderLine(text, format) {
		var now = new Date();
		var date = pad(now.getDate()) + '.' + pad(now.getMonth() + 1) + '.' + now.getFullYear();
		var time = pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
		var value = text.value.replace(/%date/g, date).replace(/%time/g, time).replace(/\$time/g, time);
		return (format.value || '') + value;
	}

	function render() {
		topPreview.textContent = renderLine(topText, topFormat);
		bottomPreview.textContent = renderLine(bottomText, bottomFormat);
	}

	topText.addEventListener('input', render);
	topFormat.addEventListener('input', render);
	bottomText.addEventListener('input', render);
	bottomFormat.addEventListener('input', render);
	render();
})();
</script>
