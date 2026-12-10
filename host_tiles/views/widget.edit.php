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

$advanced = new CWidgetFormFieldsetCollapsibleView(Widget::t('Configuración avanzada', 'Advanced configuration'));

foreach (Widget::LABELS as $label) {
	$advanced->addFieldsGroup(
		(new CWidgetFieldsGroupView($label === 'primary'
			? Widget::t('Etiqueta principal', 'Primary label')
			: Widget::t('Etiqueta secundaria', 'Secondary label')
		))
			->addClass('ht-label-group')
			->addRowClass('js-'.$label.'-group')
			->addField(new CWidgetFieldRadioButtonListView($data['fields'][$label.'_type']))
			->addField(
				(new CWidgetFieldTextAreaView($data['fields'][$label.'_text']))
					->setAdaptiveWidth(ZBX_TEXTAREA_STANDARD_WIDTH)
					->setFieldHint(makeHelpIcon(Widget::t(
						'Acepta varias líneas y macros: {HOST.NAME}, {HOST.HOST}, {HOST.IP}, {HOST.DNS}, {HOST.CONN}, {HOST.DESCRIPTION}, {ITEM.NAME}, {ITEM.KEY}, {ITEM.VALUE}, {ITEM.LASTVALUE}, {ITEM.UNITS} e {INVENTORY.*} (por ejemplo {INVENTORY.LOCATION}).',
						'Several lines and macros allowed: {HOST.NAME}, {HOST.HOST}, {HOST.IP}, {HOST.DNS}, {HOST.CONN}, {HOST.DESCRIPTION}, {ITEM.NAME}, {ITEM.KEY}, {ITEM.VALUE}, {ITEM.LASTVALUE}, {ITEM.UNITS} and {INVENTORY.*} (for example {INVENTORY.LOCATION}).'
					)))
					->addRowClass('js-'.$label.'-text')
			)
			->addField(
				(new CWidgetFieldIntegerBoxView($data['fields'][$label.'_decimals']))
					->addRowClass('js-'.$label.'-value')
			)
			->addField(
				(new CWidgetFieldRadioButtonListView($data['fields'][$label.'_size_type']))
			)
			->addField(
				(new CWidgetFieldIntegerBoxView($data['fields'][$label.'_size']))
					->addRowClass('js-'.$label.'-size')
			)
			->addField(new CWidgetFieldCheckBoxView($data['fields'][$label.'_bold']))
			->addField(new CWidgetFieldColorView($data['fields'][$label.'_color']))
			->addField(
				(new CWidgetFieldCheckBoxView($data['fields'][$label.'_units_show']))
					->addRowClass('js-'.$label.'-value')
			)
			->addField(
				(new CWidgetFieldTextBoxView($data['fields'][$label.'_units']))
					->setPlaceholder(Widget::t('vacío = del ítem', 'empty = item units'))
					->addRowClass('js-'.$label.'-value')
			)
			->addField(
				(new CWidgetFieldSelectView($data['fields'][$label.'_units_pos']))
					->addRowClass('js-'.$label.'-value')
			)
	);
}

$advanced
	->addField(new CWidgetFieldColorView($data['fields']['base_color']))
	->addField(new CWidgetFieldCheckBoxView($data['fields']['interpolation']))
	->addField(new CWidgetFieldThresholdsView($data['fields']['thresholds']));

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
		(new CWidgetFieldIntegerBoxView($data['fields']['rounding']))->addRowClass('js-rounding')
	)
	->addField(
		new CWidgetFieldIntegerBoxView($data['fields']['spacing'])
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['name_fit'])
	)
	->addFieldsGroup(
		(new CWidgetFieldsGroupView(Widget::t('Mostrar', 'Show')))
			->addClass('ht-show-group')
			->addField(new CWidgetFieldCheckBoxView($data['fields']['show_primary']))
			->addField(new CWidgetFieldCheckBoxView($data['fields']['show_secondary']))
	)
	->addFieldset($advanced)
	->includeJsFile('widget.edit.js.php')
	->addJavaScript('widget_host_tiles_form.init('.json_encode([
		'thresholds_colors' => CWidgetFieldColumnsList::THRESHOLDS_DEFAULT_COLOR_PALETTE
	]).');')
	->show();
