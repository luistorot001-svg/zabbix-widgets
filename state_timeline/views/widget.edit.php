<?php declare(strict_types = 0);
/**
 * Formulario del widget Línea de tiempo de estados.
 *
 * @var CView $this
 * @var array $data
 */

use Modules\StateTimeline\Widget;

(new CWidgetFormView($data))
	->addField(
		(new CWidgetFieldMultiSelectItemView($data['fields']['itemids']))
			->setPopupParameter('value_types', [
				ITEM_VALUE_TYPE_FLOAT,
				ITEM_VALUE_TYPE_STR,
				ITEM_VALUE_TYPE_UINT64,
				ITEM_VALUE_TYPE_TEXT
			])
	)
	->addField($data['templateid'] === null
		? new CWidgetFieldMultiSelectOverrideHostView($data['fields']['override_hostid'])
		: null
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
