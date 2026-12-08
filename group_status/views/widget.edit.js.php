<?php declare(strict_types = 0);
/**
 * Formulario del widget Estado por grupo: selectores de color y campos que dependen del modo.
 *
 * @var CView $this
 */
?>

window.widget_group_status_form = new class {

	init() {
		this._form = document.getElementById('widget-dialogue-form');

		for (const colorpicker of this._form.querySelectorAll('.<?= ZBX_STYLE_COLOR_PICKER ?> input')) {
			$(colorpicker).colorpicker({
				appendTo: '.overlay-dialogue-body',
				use_default: false
			});
		}

		for (const radio of this._form.querySelectorAll('[name="show_by"]')) {
			radio.addEventListener('change', () => this.updateForm());
		}

		this.updateForm();
	}

	updateForm() {
		const checked = this._form.querySelector('[name="show_by"]:checked');
		const by_group = checked === null || checked.value === '<?= Modules\GroupStatus\Widget::BY_GROUP ?>';

		for (const element of this._form.querySelectorAll('.js-by-group')) {
			element.style.display = by_group ? '' : 'none';
		}
	}
};
