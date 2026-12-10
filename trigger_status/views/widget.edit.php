<?php declare(strict_types = 0);
/**
 * Formulario del widget Estado de triggers.
 *
 * @var CView $this
 * @var array $data
 */

use Modules\TriggerStatus\Widget;

$groupids_field = array_key_exists('groupids', $data['fields'])
	? new CWidgetFieldMultiSelectGroupView($data['fields']['groupids'])
	: null;

$hostids_field = new CWidgetFieldMultiSelectHostView($data['fields']['hostids']);

if ($groupids_field !== null) {
	$hostids_field->setFilterPreselect([
		'id' => $groupids_field->getId(),
		'accept' => CMultiSelect::FILTER_PRESELECT_ACCEPT_ID,
		'submit_as' => 'groupid'
	]);
}

$columns = new CWidgetFormFieldsetCollapsibleView(Widget::t('Columnas y colores', 'Columns and colors'));

foreach (Widget::COLUMNS as $column => [$es, $en]) {
	$columns->addFieldsGroup(
		(new CWidgetFieldsGroupView(Widget::t($es, $en)))
			->addClass('ts-col-group')
			->addField(new CWidgetFieldCheckBoxView($data['fields']['show_'.$column]))
			->addField(new CWidgetFieldTextBoxView($data['fields']['label_'.$column]))
			->addField(new CWidgetFieldColorView($data['fields']['color_'.$column]))
	);
}

(new CWidgetFormView($data))
	->addField($groupids_field)
	->addField($hostids_field)
	->addField(array_key_exists('evaltype_host', $data['fields'])
		? new CWidgetFieldRadioButtonListView($data['fields']['evaltype_host'])
		: null
	)
	->addField(array_key_exists('host_tags', $data['fields'])
		? new CWidgetFieldTagsView($data['fields']['host_tags'])
		: null
	)
	->addField(
		new CWidgetFieldCheckBoxView($data['fields']['maintenance'])
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['rows'])
	)
	->addField(
		(new CWidgetFieldTextAreaView($data['fields']['patterns']))
			->setAdaptiveWidth(ZBX_TEXTAREA_STANDARD_WIDTH)
			->setFieldHint(makeHelpIcon(Widget::t(
				'Uno por línea, acepta *. Para ponerle nombre a la fila: Ping=*ICMP*. Con "Por patrón" cada línea es una fila; en las otras opciones sirven de filtro (vacío = todos los triggers).',
				'One per line, * allowed. To name the row: Ping=*ICMP*. With "By pattern" each line is a row; in the other options they act as a filter (empty = all triggers).'
			)))
	)
	->addField(
		new CWidgetFieldSelectView($data['fields']['min_severity'])
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['count_by'])
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['layout'])
	)
	->addField(
		new CWidgetFieldCheckBoxView($data['fields']['dim_zero'])
	)
	->addFieldset($columns)
	->includeJsFile('widget.edit.js.php')
	->addJavaScript('widget_trigger_status_form.init();')
	->show();
