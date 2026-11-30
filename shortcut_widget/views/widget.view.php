<?php declare(strict_types = 0);
/**
 * Vista del widget "Acceso directo". El texto se escapa (no admite HTML).
 *
 * @var CView $this
 * @var array $data
 */

use Modules\ShortcutWidget\Widget;

if (array_key_exists('error', $data)) {
	$body = (new CTableInfo())->setNoDataMessage($data['error']);
}
else {
	$s = $data['shortcut'];
	$has_text = $s['label'] !== '' || $s['description'] !== '';

	// Con enlace es un <a>; sin enlace, un bloque normal (útil para un logo).
	$body = $s['url'] !== '' ? (new CLink(null, $s['url']))->addClass('scw-link') : new CDiv();

	$body
		->addClass('scw')
		->addClass($s['layout'] == Widget::LAYOUT_HORIZONTAL ? 'scw-horizontal' : 'scw-vertical')
		->addClass($has_text ? null : 'scw-only-visual')
		->addStyle('--scw-visual-size: '.$s['visual_size'].';')
		->addStyle('--scw-text-size: '.$s['text_size'].';');

	if ($s['url'] !== '' && $s['new_tab']) {
		// CLink agrega rel="noopener" (y "noreferrer" si está activado en Zabbix).
		$body->setTarget('_blank');
	}

	if ($s['bg_color'] !== '') {
		$body->addClass('scw-has-bg')->addStyle('--scw-bg: #'.$s['bg_color'].';');
	}

	if ($s['icon_color'] !== '') {
		$body->addStyle('--scw-icon-color: #'.$s['icon_color'].';');
	}

	if ($s['text_color'] !== '') {
		$body->addStyle('--scw-text-color: #'.$s['text_color'].';');
	}

	if ($s['icon'] !== null) {
		// SVG fijo definido en Widget::ICONS, no viene del usuario.
		$body->addItem((new CDiv(new CJsScript($s['icon'])))->addClass('scw-visual scw-icon'));
	}
	elseif ($s['image'] !== null) {
		$visual = (new CDiv())->addClass('scw-visual scw-image');

		if (array_key_exists('missing', $s['image'])) {
			$visual
				->addClass('scw-image-missing')
				->addItem(Widget::t('Imagen no encontrada', 'Image not found'));
		}
		else {
			$alt = $has_text ? '' : $data['name'];

			$visual->addItem(
				(new CTag('img', false))
					->addClass($s['image']['dark'] !== null ? 'scw-img-light' : null)
					->setAttribute('src', $s['image']['light'])
					->setAttribute('alt', $alt)
			);

			if ($s['image']['dark'] !== null) {
				$visual->addItem(
					(new CTag('img', false))
						->addClass('scw-img-dark')
						->setAttribute('src', $s['image']['dark'])
						->setAttribute('alt', $alt)
				);
			}
		}

		$body->addItem($visual);
	}

	if ($has_text) {
		$texts = (new CDiv())->addClass('scw-texts');

		if ($s['label'] !== '') {
			$texts->addItem((new CDiv($s['label']))->addClass('scw-label'));
		}

		if ($s['description'] !== '') {
			$texts->addItem((new CDiv($s['description']))->addClass('scw-description'));
		}

		$body->addItem($texts);
	}

	if ($s['url'] !== '') {
		$body->setTitle($s['label'] !== '' ? $s['label'] : $s['url']);
	}
}

(new CWidgetView($data))
	->addItem($body)
	->show();
