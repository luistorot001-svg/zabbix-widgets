<?php declare(strict_types = 0);

namespace Modules\TriggerStatus\Includes;

use CSeverityHelper;
use CWidgetsData;
use Modules\TriggerStatus\Widget;
use Zabbix\Widgets\{
	CWidgetField,
	CWidgetForm
};
use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldColor,
	CWidgetFieldMultiSelectGroup,
	CWidgetFieldMultiSelectHost,
	CWidgetFieldRadioButtonList,
	CWidgetFieldSelect,
	CWidgetFieldTags,
	CWidgetFieldTextArea,
	CWidgetFieldTextBox
};

class WidgetForm extends CWidgetForm {

	public function validate(bool $strict = false): array {
		$errors = parent::validate($strict);

		if ($errors) {
			return $errors;
		}

		if ((int) $this->getFieldValue('rows') === Widget::ROWS_PATTERNS
				&& trim((string) $this->getFieldValue('patterns')) === '') {
			$errors[] = Widget::t('Patrones de trigger: escribe al menos una línea (por ejemplo Ping=*ICMP*).',
				'Trigger patterns: enter at least one line (for example Ping=*ICMP*).'
			);
		}

		$any = false;

		foreach (array_keys(Widget::COLUMNS) as $column) {
			$any = $any || (int) $this->getFieldValue('show_'.$column) === 1;
		}

		if (!$any) {
			$errors[] = Widget::t('Columnas: deja al menos una visible.', 'Columns: keep at least one visible.');
		}

		return $errors;
	}

	public function addFields(): self {
		$is_template = $this->isTemplateDashboard();

		$severities = [];

		foreach (range(TRIGGER_SEVERITY_NOT_CLASSIFIED, TRIGGER_SEVERITY_COUNT - 1) as $severity) {
			$severities[$severity] = CSeverityHelper::getName($severity);
		}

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
				new CWidgetFieldCheckBox('maintenance', Widget::t('Incluir equipos en mantenimiento',
					'Include hosts in maintenance'
				))
			)
			->addField(
				(new CWidgetFieldRadioButtonList('rows', Widget::t('Filas', 'Rows'), [
					Widget::ROWS_TOTAL => Widget::t('Total', 'Total'),
					Widget::ROWS_PATTERNS => Widget::t('Por patrón', 'By pattern'),
					Widget::ROWS_GROUPS => Widget::t('Por grupo', 'By group'),
					Widget::ROWS_SEVERITY => Widget::t('Por severidad', 'By severity')
				]))->setDefault(Widget::ROWS_TOTAL)
			)
			->addField(
				new CWidgetFieldTextArea('patterns', Widget::t('Patrones de trigger', 'Trigger patterns'))
			)
			->addField(
				(new CWidgetFieldSelect('min_severity', Widget::t('Severidad mínima', 'Minimum severity'), $severities))
					->setDefault(TRIGGER_SEVERITY_NOT_CLASSIFIED)
			)
			->addField(
				(new CWidgetFieldRadioButtonList('count_by', Widget::t('Contar', 'Count'), [
					Widget::COUNT_HOSTS => Widget::t('Equipos', 'Hosts'),
					Widget::COUNT_TRIGGERS => Widget::t('Triggers', 'Triggers')
				]))->setDefault(Widget::COUNT_HOSTS)
			)
			->addField(
				(new CWidgetFieldRadioButtonList('layout', Widget::t('Orientación', 'Layout'), [
					Widget::LAYOUT_HORIZONTAL => Widget::t('Horizontal', 'Horizontal'),
					Widget::LAYOUT_VERTICAL => Widget::t('Vertical', 'Vertical')
				]))->setDefault(Widget::LAYOUT_HORIZONTAL)
			)
			->addField(
				(new CWidgetFieldCheckBox('dim_zero', Widget::t('Atenuar celdas en cero', 'Dim cells with zero')))
					->setDefault(1)
			);

		foreach (Widget::COLUMNS as $column => [$es, $en, $color]) {
			$this
				->addField(
					(new CWidgetFieldCheckBox('show_'.$column, Widget::t('Mostrar', 'Show')))->setDefault(1)
				)
				->addField(
					(new CWidgetFieldTextBox('label_'.$column, Widget::t('Texto', 'Text')))
						->setDefault(Widget::t($es, $en))
				)
				->addField(
					(new CWidgetFieldColor('color_'.$column, Widget::t('Color', 'Color')))->setDefault($color)
				);
		}

		return $this;
	}
}
