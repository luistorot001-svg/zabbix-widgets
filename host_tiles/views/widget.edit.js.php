<?php declare(strict_types = 0);
/**
 * Formulario del widget Mosaico de equipos.
 *
 * @var CView $this
 */

use Modules\HostTiles\Widget;
?>

window.widget_host_tiles_form = new class {

	init({thresholds_colors}) {
		this._form = document.getElementById('widget-dialogue-form');

		for (const colorpicker of this._form.querySelectorAll('.<?= ZBX_STYLE_COLOR_PICKER ?> input')) {
			$(colorpicker).colorpicker({
				appendTo: '.overlay-dialogue-body',
				use_default: !colorpicker.name.includes('thresholds')
			});
		}

		colorPalette.setThemeColors(thresholds_colors);

		this._form.addEventListener('change', () => this.updateForm());
		this.updateForm();
	}

	updateForm() {
		const value = (name) => {
			const element = this._form.querySelector(`[name="${name}"]:checked`)
				?? this._form.querySelector(`[name="${name}"][type="hidden"]`);

			return element !== null ? element.value : null;
		};

		const toggle = (selector, visible) => {
			for (const element of this._form.querySelectorAll(selector)) {
				element.style.display = visible ? '' : 'none';
			}
		};

		toggle('.js-rounding', [
			'<?= Widget::SHAPE_HEXAGON_ROUNDED ?>', '<?= Widget::SHAPE_ROUNDED ?>'
		].includes(value('shape')));

		for (const label of ['primary', 'secondary']) {
			const shown = this._form.querySelector(`[name="show_${label}"][type="checkbox"]`)?.checked ?? true;
			const is_value = value(`${label}_type`) === '<?= Widget::LABEL_TYPE_VALUE ?>';
			const is_custom = value(`${label}_size_type`) === '<?= Widget::SIZE_CUSTOM ?>';

			toggle(`.js-${label}-group`, shown);
			toggle(`.js-${label}-text`, !is_value);
			toggle(`.js-${label}-value`, is_value);
			toggle(`.js-${label}-size`, is_custom);
		}
	}
};
