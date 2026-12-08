<?php declare(strict_types = 0);
/**
 * Vista del widget Tarjeta KPI. Todo el texto se escapa (no admite HTML).
 *
 * @var CView $this
 * @var array $data
 */

use Modules\KpiCard\Widget;

if (array_key_exists('error', $data)) {
	$body = (new CTableInfo())->setNoDataMessage($data['error']);
}
else {
	$c = $data['card'];

	$body = (new CLink(null, $c['url']))
		->addClass('kpi')
		->addStyle('--kpi-value-size: '.$c['value_size'].';')
		->addStyle('--kpi-spark: #'.($c['spark_color'] !== '' ? $c['spark_color'] : '2E86DE').';');

	// Fondo: el color del umbral (si pinta el fondo) gana sobre el color de fondo fijo.
	$threshold_on_bg = $c['color'] !== null && $c['color_target'] == Widget::COLOR_BACKGROUND;
	$bg = $threshold_on_bg ? $c['color'] : ($c['bg_color'] !== '' ? $c['bg_color'] : null);

	if ($bg !== null) {
		$body
			->addClass('kpi-bg')
			->addClass($c['bg_gradient'] ? null : 'kpi-flat')
			->addStyle('--kpi-bg: #'.$bg.';');
	}

	if ($c['color'] !== null && !$threshold_on_bg) {
		$body
			->addClass('kpi-colored')
			->addStyle('--kpi-color: #'.$c['color'].';');
	}

	if ($c['is_stale']) {
		$body->addClass('kpi-stale');
	}

	$main = (new CDiv())->addClass('kpi-main');

	if ($c['label'] !== null) {
		$main->addItem((new CDiv($c['label']))->addClass('kpi-label'));
	}

	$main->addItem(
		(new CDiv($c['value'] === null
			? $c['nodata_text']
			: ($c['units_small'] && $c['value']['units'] !== ''
				? [$c['value']['number'], (new CSpan(' '.$c['value']['units']))->addClass('kpi-units')]
				: $c['value']['number'].($c['value']['units'] !== '' ? ' '.$c['value']['units'] : '')
			)
		))
			->addClass('kpi-value')
			->addClass($c['value'] === null ? 'kpi-nodata' : null)
	);

	$meta = (new CDiv())->addClass('kpi-meta');
	$meta_count = 0;

	if ($c['change'] !== null) {
		$arrows = ['up' => '▲', 'down' => '▼', 'same' => '='];

		$meta->addItem(
			(new CSpan([
				(new CSpan($arrows[$c['change']['direction']]))->addClass('kpi-arrow'),
				' '.$c['change']['text'].' ',
				(new CSpan($c['change']['period']))->addClass('kpi-dim')
			]))
				->addClass('kpi-change')
				->addClass('kpi-'.$c['change']['mood'])
		);
		$meta_count++;
	}

	if ($c['stats'] !== null) {
		$meta->addItem(
			(new CSpan($c['stats']['min'].' · '.$c['stats']['avg'].' · '.$c['stats']['max']))->addClass('kpi-dim')
		);
		$meta_count++;
	}

	if ($c['time'] !== null) {
		$meta->addItem((new CSpan($c['time']))->addClass('kpi-dim'));
		$meta_count++;
	}

	if ($meta_count > 0) {
		$main->addItem($meta);
	}

	$body->addItem($main);

	if ($c['points'] !== null) {
		$d = '';

		foreach ($c['points'] as $i => [$x, $y]) {
			$d .= ($i == 0 ? 'M' : ' L').$x.','.$y;
		}

		$svg = (new CSvgTag('svg'))
			->setAttribute('viewBox', '0 0 100 30')
			->setAttribute('preserveAspectRatio', 'none')
			->setAttribute('aria-hidden', 'true')
			->addClass('kpi-spark');

		if ($c['spark_fill']) {
			$x_first = $c['points'][0][0];
			$x_last = $c['points'][count($c['points']) - 1][0];

			$svg->addItem(
				(new CSvgTag('path'))
					->setAttribute('d', 'M'.$x_first.',30 L'.substr($d, 1).' L'.$x_last.',30 Z')
					->addClass('kpi-spark-area')
			);
		}

		$svg->addItem(
			(new CSvgTag('path'))
				->setAttribute('d', $d)
				->setAttribute('vector-effect', 'non-scaling-stroke')
				->addClass('kpi-spark-line')
		);

		$body->addItem((new CDiv($svg))->addClass('kpi-spark-box'));
	}
}

(new CWidgetView($data))
	->addItem($body)
	->show();
