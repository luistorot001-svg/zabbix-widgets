<?php declare(strict_types = 0);

namespace Modules\KpiCard\Actions;

use API,
	CArrayHelper,
	CControllerDashboardWidgetView,
	CControllerResponseData,
	CItemHelper,
	CNumberParser,
	CParser,
	CSettingsHelper,
	CUrl,
	Manager;

use Modules\KpiCard\Widget;

class WidgetView extends CControllerDashboardWidgetView {

	// Puntos aproximados de la mini gráfica.
	private const SPARK_POINTS = 60;

	protected function doAction(): void {
		$f = $this->fields_values;
		$item = $this->getItem();

		$output = [
			'name' => $this->getName($item),
			'user' => [
				'debug_mode' => $this->getDebugMode()
			]
		];

		if ($item === null) {
			$output['error'] = _('No permissions to referred object or it does not exist!');
			$this->setResponse(new CControllerResponseData($output));

			return;
		}

		$show = array_flip($f['show']);
		$period = in_array((int) $f['period'], Widget::PERIODS) ? (int) $f['period'] : 86400;
		$time_to = time();
		$time_from = $time_to - $period;

		$units = $f['units'] !== '' ? $f['units'] : $item['units'];
		$last = $this->getLastValue($item);
		$value = $last !== null ? (float) $last['value'] : null;

		$is_stale = $last !== null && (int) $f['nodata_minutes'] > 0
			&& $time_to - (int) $last['clock'] > (int) $f['nodata_minutes'] * 60;

		$card = [
			'label' => array_key_exists(Widget::SHOW_LABEL, $show)
				? ($f['label'] !== '' ? $f['label'] : $item['name'])
				: null,
			'value' => $value !== null ? $this->formatParts($value, $units) : null,
			'units_small' => (int) $f['units_small'] === 1,
			'bg_color' => $f['bg_color'],
			'bg_gradient' => (int) $f['bg_gradient'] === 1,
			'nodata_text' => Widget::t('Sin datos', 'No data'),
			'is_stale' => $is_stale,
			'time' => array_key_exists(Widget::SHOW_TIME, $show) && $last !== null
				? zbx_date2str(DATE_TIME_FORMAT_SECONDS, $last['clock'])
				: null,
			'color' => $value !== null && !$is_stale ? $this->getThresholdColor($value, $item['units']) : null,
			'color_target' => (int) $f['color_target'],
			'value_size' => (int) $f['value_size'],
			'spark_color' => $f['spark_color'],
			'spark_fill' => (int) $f['spark_fill'] === 1,
			'points' => null,
			'change' => null,
			'stats' => null,
			'url' => $this->getUrl($item)
		];

		$need_series = array_key_exists(Widget::SHOW_SPARKLINE, $show)
			|| array_key_exists(Widget::SHOW_CHANGE, $show);

		if ($need_series || array_key_exists(Widget::SHOW_STATS, $show)) {
			$item = CItemHelper::addDataSource([$item], $time_from)[0];
		}

		if ($need_series) {
			$points = $this->getSeries($item, $time_from, $time_to, $period);

			if (array_key_exists(Widget::SHOW_SPARKLINE, $show) && count($points) > 1) {
				$card['points'] = self::toSvgPoints($points, $time_from, $time_to);
			}

			if (array_key_exists(Widget::SHOW_CHANGE, $show) && $points && $value !== null) {
				$card['change'] = $this->getChange((float) reset($points), $value, $period);
			}
		}

		if (array_key_exists(Widget::SHOW_STATS, $show)) {
			$card['stats'] = $this->getStats($item, $time_from, $time_to, $units);
		}

		$output['card'] = $card;

		$this->setResponse(new CControllerResponseData($output));
	}

	/**
	 * Ítem configurado. Con "Override host" busca el ítem con la misma clave en ese host.
	 */
	private function getItem(): ?array {
		$resolve_macros = !$this->isTemplateDashboard() || $this->fields_values['override_hostid'];

		$options = [
			'output' => ['itemid', 'hostid', $resolve_macros ? 'name_resolved' : 'name', 'value_type', 'units',
				'history', 'trends'
			],
			'webitems' => true,
			'filter' => ['value_type' => [ITEM_VALUE_TYPE_FLOAT, ITEM_VALUE_TYPE_UINT64]]
		];

		if (!$this->isTemplateDashboard() && $this->fields_values['override_hostid']) {
			$src_items = API::Item()->get([
				'output' => ['key_'],
				'itemids' => $this->fields_values['itemid'],
				'webitems' => true
			]);

			if (!$src_items) {
				return null;
			}

			$options['hostids'] = $this->fields_values['override_hostid'];
			$options['filter']['key_'] = $src_items[0]['key_'];
		}
		else {
			$options['itemids'] = $this->fields_values['itemid'];
		}

		$items = API::Item()->get($options);

		if (!$items) {
			return null;
		}

		return $resolve_macros ? CArrayHelper::renameKeys($items[0], ['name_resolved' => 'name']) : $items[0];
	}

	private function getLastValue(array $item): ?array {
		$period = timeUnitToSeconds(CSettingsHelper::get(CSettingsHelper::HISTORY_PERIOD));
		$history = Manager::History()->getLastValues([$item], 1, $period);

		return $history ? (reset($history)[0] ?? null) : null;
	}

	/**
	 * Serie del periodo agrupada en ~60 intervalos: [clock => valor], ordenada por hora.
	 */
	private function getSeries(array $item, int $time_from, int $time_to, int $period): array {
		$functions = [
			Widget::SPARK_AVG => AGGREGATE_AVG,
			Widget::SPARK_MAX => AGGREGATE_MAX,
			Widget::SPARK_MIN => AGGREGATE_MIN
		];
		$function = $functions[(int) $this->fields_values['spark_function']] ?? AGGREGATE_AVG;
		$interval = max(60, (int) ceil($period / self::SPARK_POINTS));

		$result = Manager::History()->getAggregationByInterval([$item], $time_from, $time_to, $function, $interval);

		$points = [];

		foreach ($result[$item['itemid']]['data'] ?? [] as $row) {
			// Se dibuja cada intervalo en su punto medio para que la línea no se corra.
			$points[(int) $row['tick'] + intdiv($interval, 2)] = (float) $row['value'];
		}

		ksort($points);

		return $points;
	}

	/**
	 * Convierte la serie a coordenadas de un lienzo de 100 x 30, con un margen arriba y abajo.
	 */
	private static function toSvgPoints(array $points, int $time_from, int $time_to): array {
		$min = min($points);
		$max = max($points);
		$range = $max - $min;
		$span = max(1, $time_to - $time_from);
		$coords = [];

		foreach ($points as $clock => $v) {
			$x = max(0, min(100, ($clock - $time_from) / $span * 100));
			$y = $range == 0 ? 15 : 27 - ($v - $min) / $range * 24;
			$coords[] = [round($x, 2), round($y, 2)];
		}

		return $coords;
	}

	/**
	 * Cambio entre el primer punto del periodo y el último valor.
	 */
	private function getChange(float $first, float $last, int $period): array {
		$diff = $last - $first;
		$direction = $diff > 0 ? 'up' : ($diff < 0 ? 'down' : 'same');
		$rise = (int) $this->fields_values['rise'];

		if ($direction === 'same' || $rise === Widget::RISE_NEUTRAL) {
			$mood = 'neutral';
		}
		else {
			$is_good = ($direction === 'up') === ($rise === Widget::RISE_GOOD);
			$mood = $is_good ? 'good' : 'bad';
		}

		$text = $first != 0
			? sprintf('%s%.1f %%', $diff > 0 ? '+' : '', $diff / abs($first) * 100)
			: ($diff == 0 ? '0 %' : ($diff > 0 ? '+' : '').round($diff, 2));

		return [
			'direction' => $direction,
			'mood' => $mood,
			'text' => $text,
			'period' => Widget::t('en', 'in').' '.Widget::periodLabel($period)
		];
	}

	private function getStats(array $item, int $time_from, int $time_to, string $units): ?array {
		$stats = [];

		foreach (['min' => AGGREGATE_MIN, 'avg' => AGGREGATE_AVG, 'max' => AGGREGATE_MAX] as $key => $function) {
			$result = Manager::History()->getAggregatedValues([$item], $function, $time_from, $time_to);

			$row = $result[$item['itemid']] ?? null;

			if ($row === null || !array_key_exists('value', $row) || $row['value'] === null) {
				return null;
			}

			$stats[$key] = $this->format((float) $row['value'], $units);
		}

		return [
			'min' => Widget::t('mín', 'min').' '.$stats['min'],
			'avg' => Widget::t('prom', 'avg').' '.$stats['avg'],
			'max' => Widget::t('máx', 'max').' '.$stats['max']
		];
	}

	/**
	 * Color del umbral más alto que el valor alcanzó (los umbrales vienen ordenados de menor a mayor).
	 */
	private function getThresholdColor(float $value, string $item_units): ?string {
		$parser = new CNumberParser([
			'with_size_suffix' => true,
			'with_time_suffix' => true,
			'is_binary_size' => isBinaryUnits($item_units)
		]);

		$color = null;

		foreach ($this->fields_values['thresholds'] as $threshold) {
			if ($parser->parse($threshold['threshold']) !== CParser::PARSE_SUCCESS) {
				continue;
			}

			if ($value < $parser->calcValue()) {
				break;
			}

			$color = $threshold['color'];
		}

		return $color;
	}

	/**
	 * Número y unidades por separado, para dibujar las unidades más pequeñas.
	 */
	private function formatParts(float $value, string $units): array {
		$raw = convertUnitsRaw([
			'value' => (string) $value,
			'units' => $units,
			'decimals' => (int) $this->fields_values['decimals'],
			'decimals_exact' => true
		]);

		return ['number' => (string) $raw['value'], 'units' => (string) $raw['units']];
	}

	private function format(float $value, string $units): string {
		return convertUnits([
			'value' => (string) $value,
			'units' => $units,
			'decimals' => (int) $this->fields_values['decimals'],
			'decimals_exact' => true
		]);
	}

	private function getName(?array $item): string {
		if ($this->getInput('name', '') !== '') {
			return $this->getInput('name');
		}

		if ($item === null || ($this->isTemplateDashboard() && !$this->fields_values['override_hostid'])) {
			return $this->widget->getDefaultName();
		}

		$hosts = API::Host()->get([
			'output' => ['name'],
			'hostids' => [$item['hostid']]
		]);

		return $hosts ? $hosts[0]['name'].NAME_DELIMITER.$item['name'] : $item['name'];
	}

	private function getUrl(array $item): string {
		return (new CUrl('history.php'))
			->setArgument('action', HISTORY_GRAPH)
			->setArgument('itemids[]', $item['itemid'])
			->getUrl();
	}
}
