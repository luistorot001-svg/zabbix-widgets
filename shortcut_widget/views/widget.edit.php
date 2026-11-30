<?php declare(strict_types = 0);
/**
 * Formulario del widget "Acceso directo".
 *
 * @var CView $this
 * @var array $data
 */

use Modules\ShortcutWidget\Widget;

(new CWidgetFormView($data))
	->addField(
		new CWidgetFieldRadioButtonListView($data['fields']['visual'])
	)
	->addField(
		(new CWidgetFieldSelectView($data['fields']['icon']))->addRowClass('js-row-icon')
	)
	->addField(
		(new CWidgetFieldSelectView($data['fields']['imageid']))->addRowClass('js-row-zabbix-image')
	)
	->addField(
		(new CWidgetFieldSelectView($data['fields']['imageid_dark']))->addRowClass('js-row-zabbix-image')
	)
	->addField(
		(new CWidgetFieldTextBoxView($data['fields']['image_url']))
			->setPlaceholder('https://… '.Widget::t('o', 'or').' imgs/logo.png')
			->addRowClass('js-row-url-image')
	)
	->addField(
		(new CWidgetFieldTextBoxView($data['fields']['image_url_dark']))
			->setPlaceholder(Widget::t('opcional', 'optional'))
			->addRowClass('js-row-url-image')
	)
	->addField(
		(new CWidgetFieldIntegerBoxView($data['fields']['visual_size']))->addRowClass('js-row-visual')
	)
	->addField(
		(new CWidgetFieldTextBoxView($data['fields']['label']))
			->setPlaceholder(Widget::t('opcional si hay imagen', 'optional with an image'))
	)
	->addField(
		(new CWidgetFieldTextBoxView($data['fields']['description']))
			->setPlaceholder(Widget::t('opcional', 'optional'))
	)
	->addField(
		(new CWidgetFieldRadioButtonListView($data['fields']['layout']))->addRowClass('js-row-visual')
	)
	->addField(
		new CWidgetFieldIntegerBoxView($data['fields']['text_size'])
	)
	->addField(
		new CWidgetFieldUrlView($data['fields']['url'])
	)
	->addField(
		(new CWidgetFieldCheckBoxView($data['fields']['new_tab']))->addRowClass('js-row-new-tab')
	)
	->addFieldset(
		(new CWidgetFormFieldsetCollapsibleView(Widget::t('Colores', 'Colors')))
			->addField(
				new CWidgetFieldColorView($data['fields']['bg_color'])
			)
			->addField(
				(new CWidgetFieldColorView($data['fields']['icon_color']))->addRowClass('js-row-icon')
			)
			->addField(
				new CWidgetFieldColorView($data['fields']['text_color'])
			)
	)
	->includeJsFile('widget.edit.js.php')
	->addJavaScript('widget_shortcut_form.init();')
	->show();
