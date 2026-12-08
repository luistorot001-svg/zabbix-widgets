<?php declare(strict_types = 0);
/**
 * Formulario del widget Tarjeta KPI.
 *
 * @var CView $this
 * @var array $data
 */

use Modules\KpiCard\Widget;
use Zabbix\Widgets\Fields\CWidgetFieldColumnsList;

(new CWidgetFormView($data))
	->addField(
		(new CWidgetFieldMultiSelectItemView($data['fields']['itemid']))
			->setPopupParameter('value_types', [ITEM_VALUE_TYPE_FLOAT, ITEM_VALUE_TYPE_UINT64])
	)
	->addField($data['templateid'] === null
		? new CWidgetFieldMultiSelectOverrideHostView($data['fields']['override_hostid'])
		: null
	)
	->addField(
		(new CWidgetFieldCheckBoxListView($data['fields']['show']))->setColumns(2)
	)
	->addField(
		(new CWidgetFieldTextBoxView($data['fields']['label']))
			->setPlaceholder(Widget::t('vacío = nombre del ítem', 'empty = item name'))
	)
	->addField(
		new CWidgetFieldSelectView($data['fields']['period'])
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['spark_function'])
	)
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['rise'])
	)
	->addFieldset(
		(new CWidgetFormFieldsetCollapsibleView(Widget::t('Formato y colores', 'Format and colors')))
			->addField(
				new CWidgetFieldIntegerBoxView($data['fields']['decimals'])
			)
			->addField(
				(new CWidgetFieldTextBoxView($data['fields']['units']))
					->setPlaceholder(Widget::t('vacío = unidades del ítem', 'empty = item units'))
			)
			->addField(
				new CWidgetFieldIntegerBoxView($data['fields']['value_size'])
			)
			->addField(
				new CWidgetFieldCheckBoxView($data['fields']['units_small'])
			)
			->addField(
				new CWidgetFieldColorView($data['fields']['bg_color'])
			)
			->addField(
				new CWidgetFieldCheckBoxView($data['fields']['bg_gradient'])
			)
			->addField(
				new CWidgetFieldColorView($data['fields']['spark_color'])
			)
			->addField(
				new CWidgetFieldCheckBoxView($data['fields']['spark_fill'])
			)
			->addField(
				new CWidgetFieldIntegerBoxView($data['fields']['nodata_minutes'])
			)
	)
	->addFieldset(
		(new CWidgetFormFieldsetCollapsibleView(Widget::t('Umbrales', 'Thresholds')))
			->addField(
				(new CWidgetFieldThresholdsView($data['fields']['thresholds']))->removeLabel()
			)
			->addField(
				new CWidgetFieldRadioButtonListView($data['fields']['color_target'])
			)
	)
	->includeJsFile('widget.edit.js.php')
	->addJavaScript('widget_kpi_card_form.init('.json_encode([
		'thresholds_colors' => CWidgetFieldColumnsList::THRESHOLDS_DEFAULT_COLOR_PALETTE
	]).');')
	->show();
