<?php declare(strict_types = 0);
/**
 * Formulario del widget Estado por grupo.
 *
 * @var CView $this
 * @var array $data
 */

use Modules\GroupStatus\Widget;

$groupids_field = new CWidgetFieldMultiSelectGroupView($data['fields']['groupids']);

(new CWidgetFormView($data))
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['show_by'])
	)
	->addField($groupids_field)
	->addField(
		(new CWidgetFieldMultiSelectHostView($data['fields']['hostids']))
			->setFilterPreselect([
				'id' => $groupids_field->getId(),
				'accept' => CMultiSelect::FILTER_PRESELECT_ACCEPT_ID,
				'submit_as' => 'groupid'
			])
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['evaltype_host'])
	)
	->addField(
		new CWidgetFieldTagsView($data['fields']['host_tags'])
	)
	->addField(
		new CWidgetFieldCheckBoxView($data['fields']['subgroups'])
	)
	->addField(
		(new CWidgetFieldCheckBoxView($data['fields']['short_names']))->addRowClass('js-by-group')
	)
	->addField(
		new CWidgetFieldSelectView($data['fields']['min_severity'])
	)
	->addField(
		new CWidgetFieldCheckBoxView($data['fields']['include_ack'])
	)
	->addField(
		new CWidgetFieldCheckBoxView($data['fields']['include_suppressed'])
	)
	->addField(
		(new CWidgetFieldCheckBoxListView($data['fields']['show']))->setColumns(2)
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['sort_by'])
	)
	->addFieldset(
		(new CWidgetFormFieldsetCollapsibleView(Widget::t('Apariencia', 'Appearance')))
			->addField(
				new CWidgetFieldRadioButtonListView($data['fields']['style'])
			)
			->addField(
				new CWidgetFieldIntegerBoxView($data['fields']['tile_width'])
			)
			->addField(
				new CWidgetFieldTextBoxView($data['fields']['ok_text'])
			)
			->addField(
				new CWidgetFieldColorView($data['fields']['ok_color'])
			)
			->addField(
				new CWidgetFieldColorView($data['fields']['empty_color'])
			)
	)
	->includeJsFile('widget.edit.js.php')
	->addJavaScript('widget_group_status_form.init();')
	->show();
