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
	CWidgetFieldSelect,
	CWidgetFieldTags,
	CWidgetFieldTextArea,
	CWidgetFieldTextBox,
	CWidgetFieldThresholds
};

class WidgetForm extends CWidgetForm {

	public function validate(bool $strict = false): array {
		$errors = parent::validate($strict);

		if ($errors) {
			return $errors;
		}

		$shown = false;

		foreach (Widget::LABELS as $label) {
			if ((int) $this->getFieldValue('show_'.$label) !== 1) {
				continue;
			}

			$shown = true;

			if ((int) $this->getFieldValue($label.'_type') === Widget::LABEL_TYPE_TEXT
					&& trim((string) $this->getFieldValue($label.'_text')) === '') {
				$errors[] = $label === 'primary'
					? Widget::t('Etiqueta principal: escribe el texto.', 'Primary label: enter the text.')
					: Widget::t('Etiqueta secundaria: escribe el texto.', 'Secondary label: enter the text.');
			}
		}

		if (!$shown) {
			$errors[] = Widget::t('Mostrar: marca al menos una etiqueta.', 'Show: select at least one label.');
		}

		return $errors;
	}

	public function addFields(): self {
		$is_template = $this->isTemplateDashboard();

		$this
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
				(new CWidgetFieldIntegerBox('rounding', Widget::t('Redondeado (%)', 'Rounding (%)'), 0, 50))
					->setDefault(12)
			)
			->addField(
				(new CWidgetFieldIntegerBox('spacing', Widget::t('Espaciado (px)', 'Spacing (px)'), 0, 50))
					->setDefault(4)
			)
			->addField(
				(new CWidgetFieldRadioButtonList('name_fit', Widget::t('Textos largos', 'Long texts'), [
					Widget::FIT_WRAP => Widget::t('Ajustar a la figura', 'Fit to the shape'),
					Widget::FIT_ONE_LINE => Widget::t('Una línea (recortar)', 'One line (cut)')
				]))->setDefault(Widget::FIT_WRAP)
			)
			->addField(
				new CWidgetFieldColor('base_color', Widget::t('Color de fondo', 'Background color'))
			)
			->addField(
				new CWidgetFieldCheckBox('interpolation', Widget::t('Interpolar colores', 'Color interpolation'))
			)
			->addField(
				new CWidgetFieldThresholds('thresholds', Widget::t('Umbrales', 'Thresholds'))
			);

		$defaults = [
			'primary' => [Widget::LABEL_TYPE_TEXT, '{HOST.NAME}', 20, 0],
			'secondary' => [Widget::LABEL_TYPE_VALUE, '', 30, 1]
		];

		foreach ($defaults as $label => [$type, $text, $size, $bold]) {
			$this
				->addField(
					(new CWidgetFieldCheckBox('show_'.$label, $label === 'primary'
						? Widget::t('Etiqueta principal', 'Primary label')
						: Widget::t('Etiqueta secundaria', 'Secondary label')
					))->setDefault(1)
				)
				->addField(
					(new CWidgetFieldRadioButtonList($label.'_type', Widget::t('Tipo', 'Type'), [
						Widget::LABEL_TYPE_TEXT => Widget::t('Texto', 'Text'),
						Widget::LABEL_TYPE_VALUE => Widget::t('Valor', 'Value')
					]))->setDefault($type)
				)
				->addField(
					(new CWidgetFieldTextArea($label.'_text', Widget::t('Texto', 'Text')))->setDefault($text)
				)
				->addField(
					(new CWidgetFieldIntegerBox($label.'_decimals', Widget::t('Decimales', 'Decimal places'), 0, 10))
						->setDefault(2)
				)
				->addField(
					(new CWidgetFieldCheckBox($label.'_units_show', Widget::t('Mostrar unidades', 'Show units')))->setDefault(1)
				)
				->addField(
					new CWidgetFieldTextBox($label.'_units', Widget::t('Unidades', 'Units'))
				)
				->addField(
					(new CWidgetFieldSelect($label.'_units_pos', Widget::t('Posición', 'Position'), [
						Widget::UNITS_BEFORE => Widget::t('Antes del valor', 'Before value'),
						Widget::UNITS_AFTER => Widget::t('Después del valor', 'After value')
					]))->setDefault(Widget::UNITS_AFTER)
				)
				->addField(
					(new CWidgetFieldRadioButtonList($label.'_size_type', Widget::t('Tamaño', 'Size'), [
						Widget::SIZE_AUTO => Widget::t('Auto', 'Auto'),
						Widget::SIZE_CUSTOM => Widget::t('Personalizado', 'Custom')
					]))->setDefault(Widget::SIZE_AUTO)
				)
				->addField(
					(new CWidgetFieldIntegerBox($label.'_size', Widget::t('Tamaño (%)', 'Size (%)'), 1, 100))
						->setDefault($size)
				)
				->addField(
					(new CWidgetFieldCheckBox($label.'_bold', Widget::t('Negrita', 'Bold')))->setDefault($bold)
				)
				->addField(
					new CWidgetFieldColor($label.'_color', Widget::t('Color', 'Color'))
				);
		}

		return $this;
	}
}
