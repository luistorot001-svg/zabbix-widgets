<?php declare(strict_types = 0);
/**
 * Selectores de color del formulario de la Tarjeta KPI.
 *
 * @var CView $this
 */
?>

window.widget_kpi_card_form = new class {

	init({thresholds_colors}) {
		this._form = document.getElementById('widget-dialogue-form');

		for (const colorpicker of this._form.querySelectorAll('.<?= ZBX_STYLE_COLOR_PICKER ?> input')) {
			$(colorpicker).colorpicker({
				appendTo: '.overlay-dialogue-body',
				use_default: !colorpicker.name.includes('thresholds')
			});
		}

		// Colores que se proponen al agregar una fila de umbral.
		colorPalette.setThemeColors(thresholds_colors);
	}
};
