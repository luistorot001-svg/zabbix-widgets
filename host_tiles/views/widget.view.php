<?php declare(strict_types = 0);
/**
 * Vista del widget Mosaico de equipos. Las celdas se acomodan y el texto se ajusta en
 * assets/js/class.widget.js. Todo el texto se escapa (no admite HTML).
 *
 * @var CView $this
 * @var array $data
 */

use Modules\HostTiles\Widget;

if (array_key_exists('error', $data)) {
	$body = (new CTableInfo())->setNoDataMessage($data['error']);
}
else {
	$t = $data['tiles'];

	$shape_class = [
		Widget::SHAPE_HEXAGON => 'ht-hex',
		Widget::SHAPE_HEXAGON_ROUNDED => 'ht-hex ht-hex-round',
		Widget::SHAPE_RECTANGLE => 'ht-rect',
		Widget::SHAPE_ROUNDED => 'ht-round'
	][$t['shape']] ?? 'ht-hex';

	$body = (new CDiv())
		->addClass('ht')
		->addClass($shape_class)
		->addClass($t['name_fit'] === Widget::FIT_ONE_LINE ? 'ht-one-line' : 'ht-wrap');

	foreach ($t['items'] as $tile) {
		$text = [];

		if ($t['show_name']) {
			$text[] = (new CDiv($tile['label']))->addClass('ht-name');
		}

		if ($t['show_value']) {
			$text[] = (new CDiv($tile['value'] ?? $t['nodata_text']))
				->addClass('ht-value')
				->addClass($tile['value'] === null ? 'ht-nodata-text' : null);
		}

		$cell = (new CLink(null, $tile['url']))
			->addClass('ht-cell')
			->addClass($tile['value'] === null ? 'ht-nodata' : null)
			->setAttribute('title', $tile['title'])
			->addItem([
				(new CDiv())->addClass('ht-shape'),
				(new CDiv($text))->addClass('ht-text')
			]);

		$style = '';

		if ($tile['color'] !== '') {
			$style .= '--ht-bg: #'.$tile['color'].';';
		}

		if ($tile['text_color'] !== '') {
			$style .= '--ht-fg: #'.$tile['text_color'].';';
		}

		if ($style !== '') {
			$cell->addStyle($style);
		}

		$body->addItem($cell);
	}

	if ($t['truncated'] !== null) {
		$body->addItem((new CDiv($t['truncated']))->addClass('ht-note'));
	}
}

(new CWidgetView($data))
	->addItem($body)
	->show();
