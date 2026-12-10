<?php declare(strict_types = 0);
/**
 * Formulario del widget Mosaico de equipos.
 *
 * @var CView $this
 * @var array $data
 */

use Modules\HostTiles\Widget;
use Zabbix\Widgets\Fields\CWidgetFieldColumnsList;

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
		(new CWidgetFieldPatternSelectItemView($data['fields']['items']))
			->setFilterPreselect([
				'id' => $hostids_field->getId(),
				'accept' => CMultiSelect::FILTER_PRESELECT_ACCEPT_ID,
				'submit_as' => 'hostid'
			])
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['evaltype_item'])
	)
	->addField(
		new CWidgetFieldTagsView($data['fields']['item_tags'])
	)
	->addField(
		new CWidgetFieldCheckBoxView($data['fields']['maintenance'])
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['shape'])
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['label'])
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['name_fit'])
	)
	->addField(
		new CWidgetFieldCheckBoxView($data['fields']['show_name'])
	)
	->addField(
		new CWidgetFieldCheckBoxView($data['fields']['show_value'])
	)
	->addFieldset(
		(new CWidgetFormFieldsetCollapsibleView(Widget::t('Valor y colores', 'Value and colors')))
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
	)
	->includeJsFile('widget.edit.js.php')
	->addJavaScript('widget_host_tiles_form.init('.json_encode([
		'thresholds_colors' => CWidgetFieldColumnsList::THRESHOLDS_DEFAULT_COLOR_PALETTE
	]).');')
	->show();
