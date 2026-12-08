<?php declare(strict_types = 0);
/**
 * Vista del widget Indicador y barras. Todo el texto se escapa (no admite HTML).
 *
 * @var CView $this
 * @var array $data
 */

use Modules\GaugeBar\Widget;

/**
 * Arco SVG de un indicador. Los ángulos van de -120° (izquierda abajo) a 120° (derecha abajo); 0° es arriba.
 */
$arc = static function (float $from_pct, float $to_pct, float $r): string {
	$cx = 100;
	$cy = 100;
	$a1 = deg2rad(-120 + 240 * $from_pct / 100);
	$a2 = deg2rad(-120 + 240 * $to_pct / 100);
	$large = (240 * ($to_pct - $from_pct) / 100) > 180 ? 1 : 0;

	return sprintf('M%.2f,%.2f A%.2f,%.2f 0 %d 1 %.2f,%.2f',
		$cx + $r * sin($a1), $cy - $r * cos($a1), $r, $r, $large, $cx + $r * sin($a2), $cy - $r * cos($a2)
	);
};

// Degradado CSS con los colores de la escala: "duro" (LCD) o suave (degradado).
$gradient = static function (array $stops, string $direction, bool $hard): string {
	$parts = [];

	foreach ($stops as [$from, $to, $color]) {
		if ($hard) {
			$parts[] = '#'.$color.' '.$from.'%';
			$parts[] = '#'.$color.' '.$to.'%';
		}
		else {
			$parts[] = '#'.$color.' '.(($from + $to) / 2).'%';
		}
	}

	if (count($parts) == 1) {
		$parts[] = $parts[0];
	}

	return 'linear-gradient('.$direction.', '.implode(', ', $parts).')';
};

$value_view = static function (?array $value, string $nodata, string $class) {
	if ($value === null) {
		return (new CSpan($nodata))->addClass($class)->addClass('gb-nodata');
	}

	return (new CSpan([
		$value['number'],
		$value['units'] !== '' ? (new CSpan(' '.$value['units']))->addClass('gb-units') : null
	]))->addClass($class);
};

if (array_key_exists('error', $data)) {
	$body = (new CTableInfo())->setNoDataMessage($data['error']);
}
else {
	$g = $data['gauge'];
	$body = (new CDiv())->addClass('gb');

	if ($g['display'] == Widget::DISPLAY_GAUGE) {
		$body->addClass('gb-gauges');

		foreach ($g['items'] as $item) {
			$svg = (new CSvgTag('svg'))
				->setAttribute('viewBox', '0 0 200 150')
				->setAttribute('preserveAspectRatio', 'xMidYMid meet')
				->addClass('gb-svg');

			$svg->addItem((new CSvgTag('path'))->setAttribute('d', $arc(0, 100, 76))->addClass('gb-track'));

			if ($item['value'] !== null && $item['percent'] > 0) {
				$svg->addItem(
					(new CSvgTag('path'))
						->setAttribute('d', $arc(0, max(0.5, $item['percent']), 76))
						->addClass('gb-fill')
						->setAttribute('style', 'stroke: #'.$item['color'].';')
				);
			}

			if ($g['show_markers']) {
				foreach ($g['stops'] as [$from, $to, $color]) {
					if ($to > $from) {
						$svg->addItem(
							(new CSvgTag('path'))
								->setAttribute('d', $arc($from, $to, 93))
								->addClass('gb-marker')
								->setAttribute('style', 'stroke: #'.$color.';')
						);
					}
				}
			}

			$text = (new CSvgTag('text'))
				->setAttribute('x', 100)
				->setAttribute('y', 112)
				->setAttribute('text-anchor', 'middle')
				->addClass('gb-svg-value');

			if ($item['value'] === null) {
				$text->addItem($g['nodata_text']);
			}
			else {
				$text
					->setAttribute('style', 'fill: #'.$item['color'].';')
					->addItem($item['value']['number']);

				if ($item['value']['units'] !== '') {
					$text->addItem(
						(new CSvgTag('tspan'))->addClass('gb-svg-units')->addItem(' '.$item['value']['units'])
					);
				}
			}

			$svg->addItem($text);

			$body->addItem(
				(new CLink(null, $item['url']))
					->addClass('gb-cell')
					->setAttribute('title', $item['label'])
					->addItem([
						(new CDiv($svg))->addClass('gb-svg-box'),
						(new CDiv($item['label']))->addClass('gb-label')
					])
			);
		}
	}
	else {
		$vertical = $g['display'] == Widget::DISPLAY_BAR_V;
		$direction = $vertical ? 'to top' : 'to right';

		$body
			->addClass($vertical ? 'gb-bars-v' : 'gb-bars-h')
			->addClass(['gb-style-gradient', 'gb-style-basic', 'gb-style-lcd'][$g['bar_style']] ?? 'gb-style-gradient');

		foreach ($g['items'] as $item) {
			$track = (new CDiv())->addClass('gb-track-bar');

			if ($g['bar_style'] == Widget::BAR_BASIC) {
				$scale = 'linear-gradient('.$direction.', #'.($item['color'] ?? '7F8C8D').', #'
					.($item['color'] ?? '7F8C8D').')';
			}
			else {
				$scale = $gradient($g['stops'], $direction, $g['bar_style'] == Widget::BAR_LCD);
			}

			// LCD: la escala completa apagada detrás y la parte alcanzada encendida.
			if ($g['bar_style'] == Widget::BAR_LCD) {
				$track->addItem((new CDiv())->addClass('gb-lcd-off')->addStyle('background-image: '.$scale.';'));
			}

			$clip = $vertical
				? 'inset('.(100 - $item['percent']).'% 0 0 0)'
				: 'inset(0 '.(100 - $item['percent']).'% 0 0)';

			if ($item['value'] !== null) {
				$track->addItem(
					(new CDiv())
						->addClass('gb-bar-fill')
						->addStyle('background-image: '.$scale.'; clip-path: '.$clip.';')
				);
			}

			if ($g['show_markers'] && !$vertical) {
				$markers = (new CDiv())->addClass('gb-bar-markers');

				foreach ($g['stops'] as [$from, $to, $color]) {
					$markers->addItem(
						(new CDiv())
							->addClass('gb-bar-marker')
							->addStyle('left: '.$from.'%; width: '.($to - $from).'%; background: #'.$color.';')
					);
				}

				$track = [$markers, $track];
			}

			$value = $value_view($item['value'], $g['nodata_text'], 'gb-bar-value');

			if ($item['value'] !== null) {
				$value->addStyle('color: #'.$item['color'].';');
			}

			$body->addItem(
				(new CLink(null, $item['url']))
					->addClass('gb-row')
					->setAttribute('title', $item['label'])
					->addItem([
						(new CDiv($item['label']))->addClass('gb-label'),
						(new CDiv($track))->addClass('gb-track-box'),
						$value
					])
			);
		}
	}
}

$view = (new CWidgetView($data))->addItem($body);

if (!array_key_exists('error', $data) && $data['gauge']['truncated'] !== null) {
	$view->addItem((new CDiv($data['gauge']['truncated']))->addClass('gb-note'));
}

$view->show();
