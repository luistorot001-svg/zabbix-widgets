<?php declare(strict_types = 0);

namespace Modules\GaugeBar\Includes;

use CWidgetsData;
use Modules\GaugeBar\Widget;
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
	CWidgetFieldNumericBox,
	CWidgetFieldPatternSelectItem,
	CWidgetFieldRadioButtonList,
	CWidgetFieldTags,
	CWidgetFieldTextBox,
	CWidgetFieldThresholds
};

class WidgetForm extends CWidgetForm {

	public function validate(bool $strict = false): array {
		$errors = parent::validate($strict);

		if ($errors) {
			return $errors;
		}

		if ((int) $this->getFieldValue('source') === Widget::SOURCE_PATTERNS) {
			if (!$this->getFieldValue('items')) {
				$errors[] = Widget::t('Patrones de ítem: escribe al menos un patrón (por ejemplo *CPU*).',
					'Item patterns: enter at least one pattern (for example *CPU*).');
			}
		}
		elseif (!$this->getFieldValue('itemids')) {
			$errors[] = Widget::t('Ítems: elige al menos un ítem.', 'Items: select at least one item.');
		}

		$min = $this->getFieldValue('min');
		$max = $this->getFieldValue('max');

		if ($min !== '' && $max !== '' && (float) $min >= (float) $max) {
			$errors[] = Widget::t('El mínimo debe ser menor que el máximo.', 'Min must be lower than max.');
		}

		return $errors;
	}

	public function addFields(): self {
		$is_template = $this->isTemplateDashboard();

		return $this
			->addField(
				(new CWidgetFieldRadioButtonList('source', Widget::t('Ítems por', 'Items by'), [
					Widget::SOURCE_LIST => Widget::t('Lista de ítems', 'Item list'),
					Widget::SOURCE_PATTERNS => Widget::t('Patrones de ítem', 'Item patterns')
				]))->setDefault(Widget::SOURCE_LIST)
			)
			->addField(
				(new CWidgetFieldMultiSelectItem('itemids', Widget::t('Ítems', 'Items')))
					->setFlags(CWidgetField::FLAG_LABEL_ASTERISK)
			)
			->addField(
				new CWidgetFieldMultiSelectOverrideHost()
			)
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
				(new CWidgetFieldRadioButtonList('display', Widget::t('Forma', 'Display'), [
					Widget::DISPLAY_GAUGE => Widget::t('Indicador', 'Gauge'),
					Widget::DISPLAY_BAR_H => Widget::t('Barras horizontales', 'Horizontal bars'),
					Widget::DISPLAY_BAR_V => Widget::t('Barras verticales', 'Vertical bars')
				]))->setDefault(Widget::DISPLAY_GAUGE)
			)
			->addField(
				(new CWidgetFieldRadioButtonList('bar_style', Widget::t('Estilo de barra', 'Bar style'), [
					Widget::BAR_GRADIENT => Widget::t('Degradado', 'Gradient'),
					Widget::BAR_BASIC => Widget::t('Básico', 'Basic'),
					Widget::BAR_LCD => 'LCD'
				]))->setDefault(Widget::BAR_GRADIENT)
			)
			->addField(
				(new CWidgetFieldNumericBox('min', Widget::t('Mínimo', 'Min')))->setDefault('0')
			)
			->addField(
				(new CWidgetFieldNumericBox('max', Widget::t('Máximo', 'Max')))->setDefault('100')
			)
			->addField(
				(new CWidgetFieldRadioButtonList('row_label', Widget::t('Nombre', 'Name'), [
					Widget::LABEL_ITEM => Widget::t('Ítem', 'Item'),
					Widget::LABEL_HOST_ITEM => Widget::t('Equipo: ítem', 'Host: item'),
					Widget::LABEL_HOST => Widget::t('Equipo', 'Host')
				]))->setDefault(Widget::LABEL_HOST)
			)
			->addField(
				(new CWidgetFieldIntegerBox('decimals', Widget::t('Decimales', 'Decimals'), 0, 10))->setDefault(1)
			)
			->addField(
				new CWidgetFieldTextBox('units', Widget::t('Unidades', 'Units'))
			)
			->addField(
				(new CWidgetFieldCheckBox('show_markers', Widget::t('Mostrar marcas de umbral', 'Show threshold markers')))
					->setDefault(1)
			)
			->addField(
				(new CWidgetFieldColor('base_color', Widget::t('Color base', 'Base color')))->setDefault('1E9E4A')
			)
			->addField(
				new CWidgetFieldThresholds('thresholds', Widget::t('Umbrales', 'Thresholds'))
			);
	}
}
