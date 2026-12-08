<?php declare(strict_types = 0);
/**
 * Formulario del widget Línea de tiempo de estados.
 *
 * @var CView $this
 * @var array $data
 */

use Modules\StateTimeline\Widget;

$groupids_field = array_key_exists('groupids', $data['fields'])
	? (new CWidgetFieldMultiSelectGroupView($data['fields']['groupids']))->addRowClass('js-source-patterns')
	: null;

$hostids_field = (new CWidgetFieldMultiSelectHostView($data['fields']['hostids']))->addRowClass('js-source-patterns');

if ($groupids_field !== null) {
	$hostids_field->setFilterPreselect([
		'id' => $groupids_field->getId(),
		'accept' => CMultiSelect::FILTER_PRESELECT_ACCEPT_ID,
		'submit_as' => 'groupid'
	]);
}

(new CWidgetFormView($data))
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['source'])
	)
	// Lista de ítems.
	->addField(
		(new CWidgetFieldMultiSelectItemView($data['fields']['itemids']))
			->setPopupParameter('value_types', [
				ITEM_VALUE_TYPE_FLOAT,
				ITEM_VALUE_TYPE_STR,
				ITEM_VALUE_TYPE_UINT64,
				ITEM_VALUE_TYPE_TEXT
			])
			->addRowClass('js-source-list')
	)
	->addField($data['templateid'] === null
		? (new CWidgetFieldMultiSelectOverrideHostView($data['fields']['override_hostid']))
			->addRowClass('js-source-list')
		: null
	)
	// Patrones de ítem.
	->addField($groupids_field)
	->addField($hostids_field)
	->addField(array_key_exists('evaltype_host', $data['fields'])
		? (new CWidgetFieldRadioButtonListView($data['fields']['evaltype_host']))->addRowClass('js-source-patterns')
		: null
	)
	->addField(array_key_exists('host_tags', $data['fields'])
		? (new CWidgetFieldTagsView($data['fields']['host_tags']))->addRowClass('js-source-patterns')
		: null
	)
	->addField(
		(new CWidgetFieldPatternSelectItemView($data['fields']['items']))
			->setFilterPreselect([
				'id' => $hostids_field->getId(),
				'accept' => CMultiSelect::FILTER_PRESELECT_ACCEPT_ID,
				'submit_as' => 'hostid'
			])
			->addRowClass('js-source-patterns')
	)
	->addField(
		(new CWidgetFieldRadioButtonListView($data['fields']['evaltype_item']))->addRowClass('js-source-patterns')
	)
	->addField(
		(new CWidgetFieldTagsView($data['fields']['item_tags']))->addRowClass('js-source-patterns')
	)
	->addField(
		(new CWidgetFieldCheckBoxView($data['fields']['maintenance']))->addRowClass('js-source-patterns')
	)
	->addField(
		new CWidgetFieldSelectView($data['fields']['period'])
	)
	->addField(
		(new CWidgetFieldTextBoxView($data['fields']['up_values']))->setPlaceholder('1, up')
	)
	->addField(
		(new CWidgetFieldTextBoxView($data['fields']['down_values']))
			->setPlaceholder(Widget::t('vacío = todo lo que no sea UP', 'empty = anything that is not UP'))
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['row_label'])
	)
	->addField(
		new CWidgetFieldCheckBoxView($data['fields']['show_percent'])
	)
	->addField(
		new CWidgetFieldCheckBoxView($data['fields']['show_axis'])
	)
	->addFieldset(
		(new CWidgetFormFieldsetCollapsibleView(Widget::t('Ajustes y colores', 'Settings and colors')))
			->addField(
				new CWidgetFieldIntegerBoxView($data['fields']['gap_minutes'])
			)
			->addField(
				new CWidgetFieldIntegerBoxView($data['fields']['row_height'])
			)
			->addField(
				new CWidgetFieldColorView($data['fields']['up_color'])
			)
			->addField(
				new CWidgetFieldColorView($data['fields']['down_color'])
			)
			->addField(
				new CWidgetFieldColorView($data['fields']['other_color'])
			)
			->addField(
				new CWidgetFieldColorView($data['fields']['nodata_color'])
			)
	)
	->includeJsFile('widget.edit.js.php')
	->addJavaScript('widget_state_timeline_form.init();')
	->show();
