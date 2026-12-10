<?php declare(strict_types = 0);

namespace Modules\StatusLight\Includes;

use Modules\StatusLight\Widget;
use Zabbix\Widgets\{
	CWidgetField,
	CWidgetForm
};
use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldCheckBoxList,
	CWidgetFieldColor,
	CWidgetFieldIntegerBox,
	CWidgetFieldMultiSelectItem,
	CWidgetFieldMultiSelectOverrideHost,
	CWidgetFieldRadioButtonList,
	CWidgetFieldTextBox
};

class WidgetForm extends CWidgetForm {

	/**
	 * Zabbix no guarda en la base una lista de casillas vacía, y al volver a abrir el widget aplica el valor
	 * por defecto ("Estado"). Para que se pueda dejar solo el semáforo, se guarda aparte el campo oculto
	 * "show_none" = 1 cuando el usuario desmarca todas las casillas de "Mostrar".
	 */
	protected function normalizeValues(array $values): array {
		if (array_key_exists('show', $values)) {
			// Viene del formulario: la casilla vacía llega como '' (o arreglo vacío).
			$empty = $values['show'] === '' || $values['show'] === [];
			$values['show_none'] = $empty ? 1 : 0;
		}
		elseif (array_key_exists('show_none', $values) && (int) $values['show_none'] === 1) {
			// Viene de la base: no hay casillas guardadas porque el usuario las desmarcó todas.
			$values['show'] = [];
		}

		return $values;
	}

	public function validate(bool $strict = false): array {
		$errors = parent::validate($strict);

		if ($errors) {
			return $errors;
		}

		if (trim((string) $this->getFieldValue('up_values')) === '') {
			$errors[] = Widget::t('Valores UP: escribe al menos un valor (por ejemplo 1).',
				'UP values: enter at least one value (for example 1).');
		}

		return $errors;
	}

	public function addFields(): self {
		return $this
			->addField(
				(new CWidgetFieldMultiSelectItem('itemid', Widget::t('Ítem', 'Item')))
					->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK)
					->setMultiple(false)
			)
			->addField(
				new CWidgetFieldMultiSelectOverrideHost()
			)
			->addField(
				(new CWidgetFieldTextBox('up_values', Widget::t('Valores UP', 'UP values')))
					->setDefault('1')
					->setFlags(CWidgetField::FLAG_LABEL_ASTERISK)
			)
			->addField(
				new CWidgetFieldTextBox('down_values', Widget::t('Valores DOWN', 'DOWN values'))
			)
			->addField(
				(new CWidgetFieldRadioButtonList('style', Widget::t('Estilo', 'Style'), [
					Widget::STYLE_FILL => Widget::t('Fondo completo', 'Full background'),
					Widget::STYLE_CIRCLE => Widget::t('Círculo', 'Circle')
				]))->setDefault(Widget::STYLE_FILL)
			)
			->addField(
				(new CWidgetFieldIntegerBox('light_size', Widget::t('Tamaño del círculo (%)', 'Circle size (%)'), 10, 100))->setDefault(70)
			)
			->addField(
				(new CWidgetFieldIntegerBox('text_size', Widget::t('Tamaño del texto (%)', 'Text size (%)'), 5, 100))->setDefault(35)
			)
			->addField(
				(new CWidgetFieldCheckBoxList('show', Widget::t('Mostrar', 'Show'), [
					Widget::SHOW_STATE => Widget::t('Estado', 'State'),
					Widget::SHOW_VALUE => Widget::t('Valor', 'Value'),
					Widget::SHOW_TIME => Widget::t('Hora del dato', 'Data time')
				]))->setDefault([Widget::SHOW_STATE])
			)
			->addField(
				// Campo interno, no se muestra en el formulario (ver normalizeValues()).
				new CWidgetFieldCheckBox('show_none')
			)
			->addField(
				(new CWidgetFieldTextBox('up_text', Widget::t('Texto UP', 'UP text')))->setDefault('UP')
			)
			->addField(
				(new CWidgetFieldTextBox('down_text', Widget::t('Texto DOWN', 'DOWN text')))->setDefault('DOWN')
			)
			->addField(
				(new CWidgetFieldTextBox('unknown_text', Widget::t('Texto sin datos', 'No data text')))
					->setDefault(Widget::t('SIN DATOS', 'NO DATA'))
			)
			->addField(
				(new CWidgetFieldColor('up_color', Widget::t('Color UP', 'UP color')))->setDefault('1E9E4A')
			)
			->addField(
				(new CWidgetFieldColor('down_color', Widget::t('Color DOWN', 'DOWN color')))->setDefault('D32F2F')
			)
			->addField(
				(new CWidgetFieldColor('unknown_color', Widget::t('Color sin datos', 'No data color')))->setDefault('7F8C8D')
			)
			->addField(
				(new CWidgetFieldColor('text_color', Widget::t('Color del texto', 'Text color')))->setDefault('FFFFFF')
			)
			->addField(
				(new CWidgetFieldIntegerBox('nodata_minutes', Widget::t('Sin datos después de (min)', 'No data after (min)'), 0, Widget::NODATA_MAX))->setDefault(0)
			)
			->addField(
				new CWidgetFieldCheckBox('blink_down', Widget::t('Parpadear en DOWN', 'Blink when DOWN'))
			);
	}
}
