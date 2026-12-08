<?php declare(strict_types = 0);

namespace Modules\HeaderWidget\Includes;

use CHtmlUrlValidator;
use Modules\HeaderWidget\Widget;
use Zabbix\Widgets\{
	CWidgetField,
	CWidgetForm
};
use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldColor,
	CWidgetFieldIntegerBox,
	CWidgetFieldRadioButtonList,
	CWidgetFieldTextBox
};

class WidgetForm extends CWidgetForm {

	public function validate(bool $strict = false): array {
		$errors = parent::validate($strict);

		if ($errors) {
			return $errors;
		}

		$logo = trim((string) $this->getFieldValue('logo_url'));

		if ($logo !== '' && !CHtmlUrlValidator::validate($logo, ['allow_user_macro' => false])) {
			$errors[] = Widget::t('URL del logotipo: la dirección no es válida.', 'Logo URL: the address is not valid.');
		}

		return $errors;
	}

	public function addFields(): self {
		return $this
			->addField(
				(new CWidgetFieldTextBox('title', Widget::t('Título', 'Title')))
					->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK)
			)
			->addField(
				new CWidgetFieldTextBox('subtitle', Widget::t('Subtítulo', 'Subtitle'))
			)
			->addField(
				new CWidgetFieldTextBox('logo_url', Widget::t('URL del logotipo', 'Logo URL'))
			)
			->addField(
				(new CWidgetFieldRadioButtonList('align', Widget::t('Alineación', 'Alignment'), [
					Widget::ALIGN_LEFT => Widget::t('Izquierda', 'Left'),
					Widget::ALIGN_CENTER => Widget::t('Centro', 'Center'),
					Widget::ALIGN_RIGHT => Widget::t('Derecha', 'Right')
				]))->setDefault(Widget::ALIGN_LEFT)
			)
			->addField(
				(new CWidgetFieldIntegerBox('title_size', Widget::t('Tamaño del título (px)', 'Title size (px)'), 10, 96))->setDefault(28)
			)
			->addField(
				(new CWidgetFieldCheckBox('title_bold', Widget::t('Título en negrita', 'Bold title')))->setDefault(1)
			)
			->addField(
				(new CWidgetFieldColor('bg_color', Widget::t('Color de fondo', 'Background color')))->allowInherited()
			)
			->addField(
				(new CWidgetFieldColor('text_color', Widget::t('Color del texto', 'Text color')))->allowInherited()
			);
	}
}
