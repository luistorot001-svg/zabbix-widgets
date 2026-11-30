<?php declare(strict_types = 0);

namespace Modules\ShortcutWidget\Includes;

use API,
	CHtmlUrlValidator;

use Modules\ShortcutWidget\Widget;
use Zabbix\Widgets\{
	CWidgetField,
	CWidgetForm
};
use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldColor,
	CWidgetFieldIntegerBox,
	CWidgetFieldRadioButtonList,
	CWidgetFieldSelect,
	CWidgetFieldTextBox,
	CWidgetFieldUrl
};

class WidgetForm extends CWidgetForm {

	public function validate(bool $strict = false): array {
		$errors = parent::validate($strict);

		if ($errors) {
			return $errors;
		}

		$visual = (int) $this->getFieldValue('visual');

		if ($visual == Widget::VISUAL_ZABBIX_IMAGE && (string) $this->getFieldValue('imageid') === '0') {
			$errors[] = Widget::t('Imagen: elige una imagen de la lista.', 'Image: choose an image from the list.');
		}

		if ($visual == Widget::VISUAL_URL_IMAGE) {
			foreach ([
				'image_url' => Widget::t('URL de la imagen', 'Image URL'),
				'image_url_dark' => Widget::t('URL para tema oscuro', 'URL for dark theme')
			] as $name => $label) {
				$value = trim((string) $this->getFieldValue($name));

				if ($name === 'image_url' && $value === '') {
					$errors[] = $label.': '.Widget::t('escribe la dirección de la imagen.', 'enter the image address.');
				}
				elseif ($value !== '' && !CHtmlUrlValidator::validate($value, ['allow_user_macro' => false])) {
					$errors[] = $label.': '.Widget::t('la dirección no es válida.', 'the address is not valid.');
				}
			}
		}

		if ($visual != Widget::VISUAL_ZABBIX_IMAGE && $visual != Widget::VISUAL_URL_IMAGE
				&& trim((string) $this->getFieldValue('label')) === '') {
			$errors[] = Widget::t('Texto: escríbelo, o elige una imagen para mostrar.',
				'Label: enter it, or choose an image to show.'
			);
		}

		return $errors;
	}

	public function addFields(): self {
		$images = self::getImageOptions();

		return $this
			->addField(
				(new CWidgetFieldRadioButtonList('visual', Widget::t('Mostrar', 'Show'), [
					Widget::VISUAL_ICON => Widget::t('Icono', 'Icon'),
					Widget::VISUAL_ZABBIX_IMAGE => Widget::t('Imagen de Zabbix', 'Zabbix image'),
					Widget::VISUAL_URL_IMAGE => Widget::t('Imagen por URL', 'Image by URL'),
					Widget::VISUAL_NONE => Widget::t('Solo texto', 'Text only')
				]))->setDefault(Widget::VISUAL_ICON)
			)
			->addField(
				(new CWidgetFieldSelect('icon', Widget::t('Icono', 'Icon'), Widget::getIconOptions()))->setDefault(1)
			)
			->addField(
				new CWidgetFieldImageSelect('imageid', Widget::t('Imagen', 'Image'),
					['0' => Widget::t('— Elige una imagen —', '— Choose an image —')] + $images
				)
			)
			->addField(
				new CWidgetFieldImageSelect('imageid_dark', Widget::t('Imagen para tema oscuro', 'Image for dark theme'),
					['0' => Widget::t('La misma', 'Same image')] + $images
				)
			)
			->addField(
				new CWidgetFieldTextBox('image_url', Widget::t('URL de la imagen', 'Image URL'))
			)
			->addField(
				new CWidgetFieldTextBox('image_url_dark', Widget::t('URL para tema oscuro', 'URL for dark theme'))
			)
			->addField(
				(new CWidgetFieldIntegerBox('visual_size', Widget::t('Tamaño (%)', 'Size (%)'), 10, 100))
					->setDefault(40)
			)
			->addField(
				new CWidgetFieldTextBox('label', Widget::t('Texto', 'Label'))
			)
			->addField(
				new CWidgetFieldTextBox('description', Widget::t('Descripción', 'Description'))
			)
			->addField(
				(new CWidgetFieldRadioButtonList('layout', Widget::t('Disposición', 'Layout'), [
					Widget::LAYOUT_VERTICAL => Widget::t('Arriba del texto', 'Above the text'),
					Widget::LAYOUT_HORIZONTAL => Widget::t('A la izquierda', 'On the left')
				]))->setDefault(Widget::LAYOUT_VERTICAL)
			)
			->addField(
				(new CWidgetFieldIntegerBox('text_size', Widget::t('Tamaño del texto (%)', 'Text size (%)'), 5, 60))
					->setDefault(16)
			)
			->addField(
				new CWidgetFieldUrl('url', Widget::t('Enlace', 'Link'))
			)
			->addField(
				new CWidgetFieldCheckBox('new_tab', Widget::t('Abrir en pestaña nueva', 'Open in new tab'))
			)
			->addField(
				(new CWidgetFieldColor('bg_color', Widget::t('Color de fondo', 'Background color')))->allowInherited()
			)
			->addField(
				(new CWidgetFieldColor('icon_color', Widget::t('Color del icono', 'Icon color')))->allowInherited()
			)
			->addField(
				(new CWidgetFieldColor('text_color', Widget::t('Color del texto', 'Text color')))->allowInherited()
			);
	}

	/**
	 * Imágenes subidas en Administration › General › Images: primero las de tipo "Background"
	 * (donde conviene subir los logos) y luego los iconos, cada grupo por nombre.
	 */
	private static function getImageOptions(): array {
		$images = API::Image()->get([
			'output' => ['imageid', 'name', 'imagetype']
		]);

		if (!$images) {
			return [];
		}

		usort($images, static function (array $a, array $b): int {
			return [$b['imagetype'] == IMAGE_TYPE_BACKGROUND, mb_strtolower($a['name'])]
				<=> [$a['imagetype'] == IMAGE_TYPE_BACKGROUND, mb_strtolower($b['name'])];
		});

		$options = [];

		foreach ($images as $image) {
			$options[$image['imageid']] = $image['imagetype'] == IMAGE_TYPE_BACKGROUND
				? $image['name']
				: $image['name'].' '.Widget::t('(icono)', '(icon)');
		}

		return $options;
	}
}
