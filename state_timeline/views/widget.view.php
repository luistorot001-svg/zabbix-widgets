<?php declare(strict_types = 0);
/**
 * Vista del widget Línea de tiempo de estados. Todo el texto se escapa (no admite HTML).
 *
 * @var CView $this
 * @var array $data
 */

if (array_key_exists('error', $data)) {
	$body = (new CTableInfo())->setNoDataMessage($data['error']);
}
else {
	$t = $data['timeline'];

	$body = (new CDiv())
		->addClass('stl')
		->addClass($t['show_percent'] ? 'stl-with-percent' : null)
		->addStyle('--stl-row-height: '.$t['row_height'].'px;');

	foreach ($t['colors'] as $state => $color) {
		if ($color !== '') {
			$body->addStyle('--stl-'.$state.': #'.$color.';');
		}
	}

	foreach ($t['rows'] as $row) {
		$bar = (new CDiv())->addClass('stl-bar');

		foreach ($row['segments'] as $s) {
			$bar->addItem(
				(new CDiv())
					->addClass('stl-seg')
					->addClass('stl-'.$s['state'])
					->addStyle('left: '.$s['left'].'%; width: '.$s['width'].'%;')
					->setAttribute('title', $s['hint'])
			);
		}

		$body->addItem(
			(new CDiv([
				(new CLink($row['label'], $row['url']))
					->addClass('stl-label')
					->setAttribute('title', $row['label']),
				$bar,
				$t['show_percent']
					? (new CDiv($row['percent'] ?? '–'))->addClass('stl-percent')
					: null
			]))->addClass('stl-row')
		);
	}

	if ($t['axis'] !== null) {
		$axis = (new CDiv())->addClass('stl-axis-ticks');

		foreach ($t['axis'] as $tick) {
			$axis->addItem(
				(new CSpan($tick['text']))
					->addClass('stl-tick')
					->addStyle('left: '.$tick['left'].'%;')
			);
		}

		$body->addItem(
			(new CDiv([
				(new CDiv())->addClass('stl-label'),
				$axis,
				$t['show_percent'] ? (new CDiv())->addClass('stl-percent') : null
			]))->addClass('stl-row stl-axis')
		);
	}

	if ($t['truncated'] !== null) {
		$body->addItem((new CDiv($t['truncated']))->addClass('stl-note'));
	}
}

(new CWidgetView($data))
	->addItem($body)
	->show();
