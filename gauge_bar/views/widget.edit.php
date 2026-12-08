<?php declare(strict_types = 0);
/**
 * Formulario del widget Indicador y barras.
 *
 * @var CView $this
 * @var array $data
 */

use Modules\GaugeBar\Widget;
use Zabbix\Widgets\Fields\CWidgetFieldColumnsList;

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
			->setPopupParameter('value_types', [ITEM_VALUE_TYPE_FLOAT, ITEM_VALUE_TYPE_UINT64])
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
	// Forma y escala.
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['display'])
	)
	->addField(
		(new CWidgetFieldRadioButtonListView($data['fields']['bar_style']))->addRowClass('js-bars')
	)
	->addField(
		new CWidgetFieldNumericBoxView($data['fields']['min'])
	)
	->addField(
		(new CWidgetFieldNumericBoxView($data['fields']['max']))
			->setPlaceholder(Widget::t('vacío = el valor más alto', 'empty = highest value'))
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['row_label'])
	)
	->addFieldset(
		(new CWidgetFormFieldsetCollapsibleView(Widget::t('Formato y umbrales', 'Format and thresholds')))
			->addField(
				new CWidgetFieldIntegerBoxView($data['fields']['decimals'])
			)
			->addField(
				(new CWidgetFieldTextBoxView($data['fields']['units']))
					->setPlaceholder(Widget::t('vacío = unidades del ítem', 'empty = item units'))
			)
			->addField(
				new CWidgetFieldColorView($data['fields']['base_color'])
			)
			->addField(
				new CWidgetFieldThresholdsView($data['fields']['thresholds'])
			)
			->addField(
				new CWidgetFieldCheckBoxView($data['fields']['show_markers'])
			)
	)
	->includeJsFile('widget.edit.js.php')
	->addJavaScript('widget_gauge_bar_form.init('.json_encode([
		'thresholds_colors' => CWidgetFieldColumnsList::THRESHOLDS_DEFAULT_COLOR_PALETTE
	]).');')
	->show();
