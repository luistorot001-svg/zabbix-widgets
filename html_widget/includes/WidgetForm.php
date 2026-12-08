<?php declare(strict_types = 0);

namespace Modules\HtmlWidget\Includes;

use Modules\HtmlWidget\Widget;
use Zabbix\Widgets\{
	CWidgetField,
	CWidgetForm
};
use Zabbix\Widgets\Fields\{
	CWidgetFieldColor,
	CWidgetFieldTextArea
};

class WidgetForm extends CWidgetForm {

	public function addFields(): self {
		return $this
			->addField(
				(new CWidgetFieldTextArea('content', Widget::t('Contenido HTML', 'HTML content')))
					->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK)
			)
			->addField(
				(new CWidgetFieldColor('bg_color', Widget::t('Color de fondo', 'Background color')))->allowInherited()
			);
	}
}
