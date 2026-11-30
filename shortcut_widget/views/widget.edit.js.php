<?php declare(strict_types = 0);
/**
 * Selectores de color y campos que dependen de "Mostrar" y de "Enlace".
 * Color vacío = colores del tema de Zabbix (claro u oscuro).
 *
 * @var CView $this
 */

use Modules\ShortcutWidget\Widget;
?>

window.widget_shortcut_form = new class {

	init() {
		this._form = document.getElementById('widget-dialogue-form');

		for (const colorpicker of this._form.querySelectorAll('.<?= ZBX_STYLE_COLOR_PICKER ?> input')) {
			$(colorpicker).colorpicker({
				appendTo: '.overlay-dialogue-body',
				use_default: true,
				onUpdate: window.setIndicatorColor
			});
		}

		for (const radio of this._form.querySelectorAll('[name="visual"]')) {
			radio.addEventListener('change', () => this.updateForm());
		}

		this._form.querySelector('[name="url"]').addEventListener('input', () => this.updateForm());

		this.updateForm();
	}

	updateForm() {
		const checked = this._form.querySelector('[name="visual"]:checked');
		const visual = checked !== null ? checked.value : '<?= Widget::VISUAL_ICON ?>';
		const has_url = this._form.querySelector('[name="url"]').value.trim() !== '';

		const rows = {
			'js-row-icon': visual === '<?= Widget::VISUAL_ICON ?>',
			'js-row-zabbix-image': visual === '<?= Widget::VISUAL_ZABBIX_IMAGE ?>',
			'js-row-url-image': visual === '<?= Widget::VISUAL_URL_IMAGE ?>',
			'js-row-visual': visual !== '<?= Widget::VISUAL_NONE ?>',
			'js-row-new-tab': has_url
		};

		for (const [class_name, show] of Object.entries(rows)) {
			for (const element of this._form.querySelectorAll('.' + class_name)) {
				element.style.display = show ? '' : 'none';
			}
		}
	}
};
