<?php defined('SYSPATH') OR die('No direct script access.'); ?>
<h1 class="h5 mb-1"><?php echo $values['ID'] ? 'Текст #'.(int) $values['ID'] : 'Новый текст'; ?></h1>
<p class="small text-body-secondary mb-2">
	Таблица ad_messages. Объявление состоит из двух строк: верхней и нижней.
	У каждой строки свой текст и свои параметры (режим вывода fixed / scroll).
	Текст передаётся на табло в кодировке WIN1251.
</p>

<?php if ( ! empty($errors)): ?>
	<div class="alert alert-danger py-2 small mb-2" role="alert">
		<ul class="mb-0 ps-3">
			<?php foreach ($errors as $error): ?>
				<li><?php echo HTML::chars($error); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<form method="post" action="<?php echo URL::site('adtablo/message'.($values['ID'] ? '/'.(int) $values['ID'] : '')); ?>">
	<input type="hidden" name="token" value="<?php echo HTML::chars(Security::token()); ?>">

	<div class="row g-2 mb-2">
		<div class="col-lg-6">
			<div class="card h-100">
				<div class="card-header py-1 px-2">
					<h2 class="small fw-semibold mb-0">Верхняя строка</h2>
				</div>
				<div class="card-body p-2">
					<div class="mb-2">
						<label for="top_text" class="form-label small mb-1">Текст верхней строки</label>
						<textarea id="top_text" name="top_text" class="form-control form-control-sm" rows="2" maxlength="500"><?php echo HTML::chars($values['TOP_TEXT']); ?></textarea>
						<div class="form-text">
							Например, номер телефона. Подстановки: <code>%date</code> — текущая дата,
							<code>%time</code> — текущее время.
							Ограничение: <?php echo (int) Kohana::$config->load('adtablo')->get('max_text_length', 240); ?> байт.
						</div>
					</div>

					<div class="row g-2">
						<div class="col-sm-6">
							<label for="top_mode" class="form-label small mb-1">Параметры верхней строки</label>
							<select id="top_mode" name="top_mode" class="form-select form-select-sm">
								<?php foreach ($modes as $mode => $definition): ?>
									<option value="<?php echo HTML::chars($mode); ?>" <?php echo ($values['TOP_MODE'] === $mode) ? 'selected' : ''; ?>>
										<?php echo HTML::chars($definition['label']); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<div class="form-text"><code>fixed</code> — фиксированная надпись, <code>scroll</code> — бегущая строка.</div>
						</div>
						<div class="col-sm-6">
							<label for="top_format" class="form-label small mb-1">Оформление верхней строки</label>
							<input id="top_format" type="text" name="top_format" class="form-control form-control-sm" value="<?php echo HTML::chars($values['TOP_FORMAT']); ?>" placeholder="{color:#ffffff}">
							<div class="form-text">Необязательно. Передаётся перед текстом строки.</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="col-lg-6">
			<div class="card h-100">
				<div class="card-header py-1 px-2">
					<h2 class="small fw-semibold mb-0">Нижняя строка</h2>
				</div>
				<div class="card-body p-2">
					<div class="mb-2">
						<label for="bottom_text" class="form-label small mb-1">Текст нижней строки</label>
						<textarea id="bottom_text" name="bottom_text" class="form-control form-control-sm" rows="2" maxlength="500"><?php echo HTML::chars($values['BOTTOM_TEXT']); ?></textarea>
						<div class="form-text">
							Например, рекламный текст. Подстановки: <code>%date</code>,
							<code>%time</code>. Ограничение: <?php echo (int) Kohana::$config->load('adtablo')->get('max_text_length', 240); ?> байт.
						</div>
					</div>

					<div class="row g-2">
						<div class="col-sm-6">
							<label for="bottom_mode" class="form-label small mb-1">Параметры нижней строки</label>
							<select id="bottom_mode" name="bottom_mode" class="form-select form-select-sm">
								<?php foreach ($modes as $mode => $definition): ?>
									<option value="<?php echo HTML::chars($mode); ?>" <?php echo ($values['BOTTOM_MODE'] === $mode) ? 'selected' : ''; ?>>
										<?php echo HTML::chars($definition['label']); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<div class="form-text"><code>fixed</code> — фиксированная надпись, <code>scroll</code> — бегущая строка.</div>
						</div>
						<div class="col-sm-6">
							<label for="bottom_format" class="form-label small mb-1">Оформление нижней строки</label>
							<input id="bottom_format" type="text" name="bottom_format" class="form-control form-control-sm" value="<?php echo HTML::chars($values['BOTTOM_FORMAT']); ?>" placeholder="{color:#ffffff}">
							<div class="form-text">Необязательно. Например, цвет бегущей строки.</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="card border-0 bg-body-secondary mb-2">
		<div class="card-body py-2 px-2">
			<div class="small text-body-secondary text-uppercase fw-semibold">Пример вывода</div>
			<div class="text-break mt-1">
				<div id="preview_top"></div>
				<div id="preview_bottom"></div>
			</div>
		</div>
	</div>

	<div class="d-flex flex-wrap gap-1">
		<button class="btn btn-sm btn-primary" type="submit">Сохранить</button>
		<a class="btn btn-sm btn-outline-secondary" href="<?php echo URL::site('adtablo/messages'); ?>">Отмена</a>
	</div>
</form>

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
