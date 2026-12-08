<?php declare(strict_types = 0);
/**
 * Formulario del widget Indicador y barras.
 *
 * @var CView $this
 */

use Modules\GaugeBar\Widget;
?>

window.widget_gauge_bar_form = new class {

	init({thresholds_colors}) {
		this._form = document.getElementById('widget-dialogue-form');

		for (const colorpicker of this._form.querySelectorAll('.<?= ZBX_STYLE_COLOR_PICKER ?> input')) {
			$(colorpicker).colorpicker({
				appendTo: '.overlay-dialogue-body',
				use_default: !colorpicker.name.includes('thresholds')
			});
		}

		colorPalette.setThemeColors(thresholds_colors);

		for (const radio of this._form.querySelectorAll('[name="source"], [name="display"]')) {
			radio.addEventListener('change', () => this.updateForm());
		}

		this.updateForm();
	}

	updateForm() {
		const value = (name) => {
			const checked = this._form.querySelector(`[name="${name}"]:checked`);

			return checked !== null ? checked.value : null;
		};

		const is_patterns = value('source') === '<?= Widget::SOURCE_PATTERNS ?>';
		const is_gauge = value('display') === null || value('display') === '<?= Widget::DISPLAY_GAUGE ?>';

		const toggle = (selector, visible) => {
			for (const element of this._form.querySelectorAll(selector)) {
				element.style.display = visible ? '' : 'none';
			}
		};

		toggle('.js-source-list', !is_patterns);
		toggle('.js-source-patterns', is_patterns);
		toggle('.js-bars', !is_gauge);
	}
};
