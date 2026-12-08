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
	}
};
