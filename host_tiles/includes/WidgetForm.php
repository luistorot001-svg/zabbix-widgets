<?php declare(strict_types = 0);

namespace Modules\HostTiles\Includes;

use CWidgetsData;
use Modules\HostTiles\Widget;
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

		if ((int) $this->getFieldValue('show_name') !== 1 && (int) $this->getFieldValue('show_value') !== 1) {
			$errors[] = Widget::t('Mostrar: marca al menos el nombre o el valor.',
				'Show: select at least the name or the value.'
			);
		}

		return $errors;
	}

	public function addFields(): self {
		$is_template = $this->isTemplateDashboard();

		return $this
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
					->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK)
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
				(new CWidgetFieldRadioButtonList('shape', Widget::t('Figura', 'Shape'), [
					Widget::SHAPE_HEXAGON => Widget::t('Hexágonos', 'Hexagons'),
					Widget::SHAPE_HEXAGON_ROUNDED => Widget::t('Hexágonos redondeados', 'Rounded hexagons'),
					Widget::SHAPE_RECTANGLE => Widget::t('Rectángulos', 'Rectangles'),
					Widget::SHAPE_ROUNDED => Widget::t('Rectángulos redondeados', 'Rounded rectangles')
				]))->setDefault(Widget::SHAPE_HEXAGON)
			)
			->addField(
				(new CWidgetFieldRadioButtonList('label', Widget::t('Etiqueta', 'Label'), [
					Widget::LABEL_HOST => Widget::t('Equipo', 'Host'),
					Widget::LABEL_ITEM => Widget::t('Ítem', 'Item'),
					Widget::LABEL_HOST_ITEM => Widget::t('Equipo: ítem', 'Host: item')
				]))->setDefault(Widget::LABEL_HOST)
			)
			->addField(
				(new CWidgetFieldRadioButtonList('name_fit', Widget::t('Nombres largos', 'Long names'), [
					Widget::FIT_WRAP => Widget::t('Ajustar a la figura', 'Fit to the shape'),
					Widget::FIT_ONE_LINE => Widget::t('Una línea (recortar)', 'One line (cut)')
				]))->setDefault(Widget::FIT_WRAP)
			)
			->addField(
				(new CWidgetFieldCheckBox('show_name', Widget::t('Mostrar nombre', 'Show name')))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldCheckBox('show_value', Widget::t('Mostrar valor', 'Show value')))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldIntegerBox('decimals', Widget::t('Decimales', 'Decimals'), 0, 10))->setDefault(2)
			)
			->addField(
				new CWidgetFieldTextBox('units', Widget::t('Unidades', 'Units'))
			)
			->addField(
				new CWidgetFieldColor('base_color', Widget::t('Color de fondo', 'Background color'))
			)
			->addField(
				new CWidgetFieldThresholds('thresholds', Widget::t('Umbrales', 'Thresholds'))
			);
	}
}
