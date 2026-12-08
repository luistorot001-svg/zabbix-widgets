<?php declare(strict_types = 0);
/**
 * Selectores de color del formulario de la Línea de tiempo de estados.
 *
 * @var CView $this
 */
?>

window.widget_state_timeline_form = new class {

	init() {
		this._form = document.getElementById('widget-dialogue-form');

		for (const colorpicker of this._form.querySelectorAll('.<?= ZBX_STYLE_COLOR_PICKER ?> input')) {
			$(colorpicker).colorpicker({
				appendTo: '.overlay-dialogue-body',
				use_default: false
			});
		}

		for (const radio of this._form.querySelectorAll('[name="source"]')) {
			radio.addEventListener('change', () => this.updateForm());
		}

		this.updateForm();
	}

	// Muestra solo los campos del origen elegido: lista de ítems o patrones.
	updateForm() {
		const checked = this._form.querySelector('[name="source"]:checked');
		const is_patterns = checked !== null
			&& checked.value === '<?= Modules\StateTimeline\Widget::SOURCE_PATTERNS ?>';

		for (const element of this._form.querySelectorAll('.js-source-list')) {
			element.style.display = is_patterns ? 'none' : '';
		}

		for (const element of this._form.querySelectorAll('.js-source-patterns')) {
			element.style.display = is_patterns ? '' : 'none';
		}
	}
};
