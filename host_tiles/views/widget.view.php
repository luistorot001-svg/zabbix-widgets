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
		->setAttribute('data-rounding', $t['rounding'])
		->setAttribute('data-spacing', $t['spacing'])
		->addClass($t['name_fit'] === Widget::FIT_ONE_LINE ? 'ht-one-line' : 'ht-wrap');

	foreach ($t['items'] as $tile) {
		$text = [];

		foreach ($tile['labels'] as $label) {
			$div = (new CDiv($label['text']))
				->addClass('ht-label')
				->addClass($label['kind'] === 'value' ? 'ht-value' : 'ht-name')
				->addClass($label['bold'] ? 'ht-bold' : null)
				->addClass($label['nodata'] ? 'ht-nodata-text' : null)
				->setAttribute('data-pos', $label['pos'])
				->setAttribute('data-size', $label['size']);

			if ($label['color'] !== '') {
				$div->addStyle('color: #'.$label['color'].';');
			}

			$text[] = $div;
		}

		$cell = (new CLink(null, $tile['url']))
			->addClass('ht-cell')
			->addClass($tile['nodata'] ? 'ht-nodata' : null)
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
