<?php declare(strict_types = 0);

namespace Modules\StateTimeline\Includes;

use CWidgetsData;
use Modules\StateTimeline\Widget;
use Zabbix\Widgets\{
	CWidgetField,
	CWidgetForm
};
use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldColor,
	CWidgetFieldIntegerBox,
	CWidgetFieldMultiSelectGroup,
	CWidgetFieldMultiSelectHost,
	CWidgetFieldMultiSelectItem,
	CWidgetFieldMultiSelectOverrideHost,
	CWidgetFieldRadioButtonList,
	CWidgetFieldPatternSelectItem,
	CWidgetFieldSelect,
	CWidgetFieldTags,
	CWidgetFieldTextBox
};

class WidgetForm extends CWidgetForm {

	public function validate(bool $strict = false): array {
		$errors = parent::validate($strict);

		if ($errors) {
			return $errors;
		}

		// Según el origen, la lista de ítems o los patrones son obligatorios.
		if ((int) $this->getFieldValue('source') === Widget::SOURCE_PATTERNS) {
			if (!$this->getFieldValue('items')) {
				$errors[] = Widget::t('Patrones de ítem: escribe al menos un patrón (por ejemplo *ping*).',
					'Item patterns: enter at least one pattern (for example *ping*).');
			}
		}
		elseif (!$this->getFieldValue('itemids')) {
			$errors[] = Widget::t('Ítems: elige al menos un ítem.', 'Items: select at least one item.');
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

		$is_template = $this->isTemplateDashboard();

		return $this
			->addField(
				(new CWidgetFieldRadioButtonList('source', Widget::t('Ítems por', 'Items by'), [
					Widget::SOURCE_LIST => Widget::t('Lista de ítems', 'Item list'),
					Widget::SOURCE_PATTERNS => Widget::t('Patrones de ítem', 'Item patterns')
				]))->setDefault(Widget::SOURCE_LIST)
			)
			// Origen "Lista de ítems".
			->addField(
				(new CWidgetFieldMultiSelectItem('itemids', Widget::t('Ítems', 'Items')))
					->setFlags(CWidgetField::FLAG_LABEL_ASTERISK)
			)
			->addField(
				new CWidgetFieldMultiSelectOverrideHost()
			)
			// Origen "Patrones de ítem": filtros de equipos e ítems.
			->addField($is_template
				? null
				: new CWidgetFieldMultiSelectGroup('groupids', Widget::t('Grupos de equipos', 'Host groups'))
			)
			->addField(
				(new CWidgetFieldMultiSelectHost('hostids', Widget::t('Equipos', 'Hosts')))
					->setDefault($is_template
						? [
							CWidgetField::FOREIGN_REFERENCE_KEY => CWidgetField::createTypedReference(
								CWidgetField::REFERENCE_DASHBOARD, CWidgetsData::DATA_TYPE_HOST_IDS
							)
						]
						: []
					)
			)
			->addField($is_template
				? null
				: (new CWidgetFieldRadioButtonList('evaltype_host', Widget::t('Etiquetas de equipo', 'Host tags'), [
					TAG_EVAL_TYPE_AND_OR => Widget::t('Y/O', 'And/Or'),
					TAG_EVAL_TYPE_OR => Widget::t('O', 'Or')
				]))->setDefault(TAG_EVAL_TYPE_AND_OR)
			)
			->addField($is_template
				? null
				: new CWidgetFieldTags('host_tags')
			)
			->addField(
				(new CWidgetFieldPatternSelectItem('items', Widget::t('Patrones de ítem', 'Item patterns')))
					->setFlags(CWidgetField::FLAG_LABEL_ASTERISK)
			)
			->addField(
				(new CWidgetFieldRadioButtonList('evaltype_item', Widget::t('Etiquetas de ítem', 'Item tags'), [
					TAG_EVAL_TYPE_AND_OR => Widget::t('Y/O', 'And/Or'),
					TAG_EVAL_TYPE_OR => Widget::t('O', 'Or')
				]))->setDefault(TAG_EVAL_TYPE_AND_OR)
			)
			->addField(
				new CWidgetFieldTags('item_tags')
			)
			->addField(
				new CWidgetFieldCheckBox('maintenance', Widget::t('Mostrar equipos en mantenimiento',
					'Show hosts in maintenance'
				))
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
