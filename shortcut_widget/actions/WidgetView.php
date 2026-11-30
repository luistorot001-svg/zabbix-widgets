<?php declare(strict_types = 0);

namespace Modules\ShortcutWidget\Actions;

use API,
	CControllerDashboardWidgetView,
	CControllerResponseData,
	CHtmlUrlValidator,
	CMacrosResolverHelper,
	CUrl;

use Modules\ShortcutWidget\Widget;

class WidgetView extends CControllerDashboardWidgetView {

	protected function doAction(): void {
		$f = $this->fields_values;

		$output = [
			'name' => $this->getInput('name', $this->widget->getDefaultName()),
			'user' => [
				'debug_mode' => $this->getDebugMode()
			]
		];

		$url = $this->getLinkUrl();

		if ($url !== '' && !CHtmlUrlValidator::validate($url, ['allow_user_macro' => false])) {
			$output['error'] = sprintf(Widget::t('El enlace "%1$s" no es válido.', 'The link "%1$s" is not valid.'), $url);
			$this->setResponse(new CControllerResponseData($output));

			return;
		}

		$visual = (int) $f['visual'];
		$image = null;
		$icon = null;

		if ($visual == Widget::VISUAL_ICON) {
			$icon = Widget::getIconSvg((int) $f['icon']);
		}
		elseif ($visual == Widget::VISUAL_ZABBIX_IMAGE) {
			$image = $this->getZabbixImage((string) $f['imageid'], (string) $f['imageid_dark']);
		}
		elseif ($visual == Widget::VISUAL_URL_IMAGE) {
			$image = $this->getUrlImage(trim($f['image_url']), trim($f['image_url_dark']));
		}

		$output['shortcut'] = [
			'label' => $f['label'],
			'description' => $f['description'],
			'url' => $url,
			'new_tab' => (int) $f['new_tab'] === 1,
			'icon' => $icon,
			'image' => $image,
			'layout' => (int) $f['layout'],
			'visual_size' => (int) $f['visual_size'],
			'text_size' => (int) $f['text_size'],
			'bg_color' => (string) ($f['bg_color'] ?? ''),
			'icon_color' => (string) ($f['icon_color'] ?? ''),
			'text_color' => (string) ($f['text_color'] ?? '')
		];

		$this->setResponse(new CControllerResponseData($output));
	}

	/**
	 * Enlace con las macros de usuario globales ({$MI.URL}) ya reemplazadas, igual que en el widget URL.
	 * Vacío si el widget no lleva enlace.
	 */
	private function getLinkUrl(): string {
		$url = trim($this->fields_values['url']);

		if ($url === '') {
			return '';
		}

		$resolved = CMacrosResolverHelper::resolveWidgetURL([
			'config' => 'widgetURLUser',
			'url' => $url,
			'hostid' => '0'
		]);

		return $resolved ?: $url;
	}

	/**
	 * Imagen guardada en Administration › General › Images. Zabbix la entrega con imgstore.php.
	 * Devuelve ['light' => url, 'dark' => url|null] o ['missing' => true] si la borraron.
	 */
	private function getZabbixImage(string $imageid, string $imageid_dark): array {
		$ids = array_values(array_filter([$imageid, $imageid_dark], static fn($id) => $id !== '' && $id !== '0'));

		$found = $ids
			? array_column(API::Image()->get(['output' => ['imageid'], 'imageids' => $ids]), 'imageid', 'imageid')
			: [];

		if (!array_key_exists($imageid, $found)) {
			return ['missing' => true];
		}

		$src = static fn(string $id): string => (new CUrl('imgstore.php'))->setArgument('iconid', $id)->getUrl();

		return [
			'light' => $src($imageid),
			'dark' => array_key_exists($imageid_dark, $found) ? $src($imageid_dark) : null
		];
	}

	private function getUrlImage(string $url, string $url_dark): array {
		$valid = static fn(string $u): bool => $u !== '' && CHtmlUrlValidator::validate($u, ['allow_user_macro' => false]);

		if (!$valid($url)) {
			return ['missing' => true];
		}

		return [
			'light' => $url,
			'dark' => $valid($url_dark) ? $url_dark : null
		];
	}
}
