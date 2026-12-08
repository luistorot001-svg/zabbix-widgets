<?php declare(strict_types = 0);

namespace Modules\StateTimeline\Includes;

use Modules\StateTimeline\Widget;
use Zabbix\Widgets\{
	CWidgetField,
	CWidgetForm
};
use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldColor,
	CWidgetFieldIntegerBox,
	CWidgetFieldMultiSelectItem,
	CWidgetFieldMultiSelectOverrideHost,
	CWidgetFieldRadioButtonList,
	CWidgetFieldSelect,
	CWidgetFieldTextBox
};

class WidgetForm extends CWidgetForm {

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
		$periods = [];

		foreach (Widget::PERIODS as $seconds) {
			$periods[$seconds] = Widget::periodLabel($seconds);
		}

		return $this
			->addField(
				(new CWidgetFieldMultiSelectItem('itemids', Widget::t('Ítems', 'Items')))
					->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK)
			)
			->addField(
				new CWidgetFieldMultiSelectOverrideHost()
			)
			->addField(
				(new CWidgetFieldSelect('period', Widget::t('Periodo', 'Period'), $periods))->setDefault(86400)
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
				(new CWidgetFieldRadioButtonList('row_label', Widget::t('Nombre de la fila', 'Row name'), [
					Widget::LABEL_ITEM => Widget::t('Ítem', 'Item'),
					Widget::LABEL_HOST_ITEM => Widget::t('Equipo: ítem', 'Host: item'),
					Widget::LABEL_HOST => Widget::t('Equipo', 'Host')
				]))->setDefault(Widget::LABEL_HOST_ITEM)
			)
			->addField(
				(new CWidgetFieldCheckBox('show_percent', Widget::t('Mostrar % UP', 'Show UP %')))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldCheckBox('show_axis', Widget::t('Mostrar eje de tiempo', 'Show time axis')))
					->setDefault(1)
			)
			->addField(
				(new CWidgetFieldIntegerBox('gap_minutes', Widget::t('Hueco sin datos (min)', 'No data gap (min)'), 1, 1440))
					->setDefault(10)
			)
			->addField(
				(new CWidgetFieldIntegerBox('row_height', Widget::t('Alto de la barra (px)', 'Bar height (px)'), 8, 80))
					->setDefault(22)
			)
			->addField(
				(new CWidgetFieldColor('up_color', Widget::t('Color UP', 'UP color')))->setDefault('1E9E4A')
			)
			->addField(
				(new CWidgetFieldColor('down_color', Widget::t('Color DOWN', 'DOWN color')))->setDefault('D32F2F')
			)
			->addField(
				(new CWidgetFieldColor('other_color', Widget::t('Color otro valor', 'Other value color')))
					->setDefault('F0A30A')
			)
			->addField(
				(new CWidgetFieldColor('nodata_color', Widget::t('Color sin datos', 'No data color')))
					->setDefault('9AA5AD')
			);
	}
}
