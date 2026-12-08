<?php declare(strict_types = 0);
/**
 * Vista del widget Estado por grupo. Todo el texto se escapa (no admite HTML).
 *
 * @var CView $this
 * @var array $data
 */

use Modules\GroupStatus\Widget;

$s = $data['status'];

if (!$s['tiles']) {
	$body = (new CTableInfo())->setNoDataMessage($s['empty_text']);
}
else {
	$grid = (new CDiv())
		->addClass('gst')
		->addClass($s['style'] == Widget::STYLE_BORDER ? 'gst-border' : 'gst-fill')
		->addStyle('--gst-min: '.$s['tile_width'].'px;');

	foreach ($s['tiles'] as $tile) {
		$details = (new CDiv())->addClass('gst-details');

		if ($tile['counts']) {
			$counts = (new CDiv())->addClass('gst-counts');

			foreach ($tile['counts'] as $c) {
				$counts->addItem(
					(new CSpan([
						(new CSpan($c['count']))->addClass('gst-count'),
						' '.$c['name']
					]))
						->addClass('gst-chip')
						->addStyle('--gst-chip: #'.$c['color'].';')
				);
			}

			$details->addItem($counts);
		}

		if ($tile['hosts'] !== null) {
			$details->addItem((new CDiv($tile['hosts']))->addClass('gst-hosts'));
		}

		$grid->addItem(
			(new CLink(null, $tile['url']))
				->addClass('gst-tile')
				->addClass($tile['has_problems'] ? 'gst-problem' : null)
				->addStyle('--gst-color: #'.$tile['color'].';')
				->setAttribute('title', $tile['full_name'])
				->addItem([
					(new CDiv($tile['name']))->addClass('gst-name'),
					(new CDiv($tile['state']))->addClass('gst-state'),
					$details
				])
		);
	}

	$body = [$grid];

	if ($s['truncated'] !== null) {
		$body[] = (new CDiv($s['truncated']))->addClass('gst-note');
	}
}

(new CWidgetView($data))
	->addItem($body)
	->show();
