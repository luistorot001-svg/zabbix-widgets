<?php declare(strict_types = 0);

namespace Modules\GaugeBar\Actions;

use API,
	CArrayHelper,
	CControllerDashboardWidgetView,
	CControllerResponseData,
	CNumberParser,
	CParser,
	CSettingsHelper,
	CUrl,
	Manager;

use Modules\GaugeBar\Widget;

class WidgetView extends CControllerDashboardWidgetView {

	// Máximo de ítems dibujados.
	private const MAX_ITEMS = 50;

	private int $total_items = 0;

	protected function doAction(): void {
		$f = $this->fields_values;

		$output = [
			'name' => $this->getInput('name', $this->widget->getDefaultName()),
			'user' => [
				'debug_mode' => $this->getDebugMode()
			]
		];

		$items = (int) $f['source'] === Widget::SOURCE_PATTERNS ? $this->getItemsByPatterns() : $this->getItemsByList();

		if (!$items) {
			$output['error'] = _('No permissions to referred object or it does not exist!');
			$this->setResponse(new CControllerResponseData($output));

			return;
		}

		$history_period = timeUnitToSeconds(CSettingsHelper::get(CSettingsHelper::HISTORY_PERIOD));
		$last_values = Manager::History()->getLastValues($items, 1, $history_period);

		$values = [];

		foreach ($items as $item) {
			$values[$item['itemid']] = array_key_exists($item['itemid'], $last_values)
				? (float) $last_values[$item['itemid']][0]['value']
				: null;
		}

		// Mínimo y máximo de la escala. Máximo vacío = el valor más alto (o 100 si no hay datos).
		$min = $f['min'] !== '' ? (float) $f['min'] : 0.0;
		$known = array_filter($values, static fn($v) => $v !== null);
		$max = $f['max'] !== '' ? (float) $f['max'] : ($known ? max($known) : 100.0);

		if ($max <= $min) {
			$max = $min + 1;
		}

		$thresholds = $this->parseThresholds($items[0]['units'] ?? '');
		$stops = $this->colorStops($thresholds, $min, $max);

		$gauges = [];

		foreach ($items as $item) {
			$value = $values[$item['itemid']];
			$units = $f['units'] !== '' ? $f['units'] : $item['units'];

			$gauges[] = [
				'label' => $this->getLabel($item),
				'value' => $value !== null ? $this->format($value, $units) : null,
				'percent' => $value !== null ? round(max(0, min(1, ($value - $min) / ($max - $min))) * 100, 2) : 0,
				'color' => $value !== null ? $this->colorFor($value, $thresholds) : null,
				'url' => (new CUrl('history.php'))
					->setArgument('action', HISTORY_GRAPH)
					->setArgument('itemids[]', $item['itemid'])
					->getUrl()
			];
		}

		$output['gauge'] = [
			'items' => $gauges,
			'display' => (int) $f['display'],
			'bar_style' => (int) $f['bar_style'],
			'show_markers' => (int) $f['show_markers'] === 1,
			'stops' => $stops,
			'nodata_text' => Widget::t('Sin datos', 'No data'),
			'truncated' => $this->total_items > self::MAX_ITEMS
				? Widget::t('Se muestran '.self::MAX_ITEMS.' de '.$this->total_items.' ítems.',
					'Showing '.self::MAX_ITEMS.' of '.$this->total_items.' items.'
				)
				: null
		];

		$this->setResponse(new CControllerResponseData($output));
	}

	/**
	 * Ítems numéricos elegidos uno por uno, en el mismo orden. Con "Override host" usa las mismas claves en
	 * ese equipo.
	 */
	private function getItemsByList(): array {
		$f = $this->fields_values;
		$resolve_macros = !$this->isTemplateDashboard() || $f['override_hostid'];
		$name_field = $resolve_macros ? 'name_resolved' : 'name';

		$options = [
			'output' => ['itemid', 'hostid', 'key_', $name_field, 'value_type', 'units'],
			'selectHosts' => ['name'],
			'webitems' => true,
			'filter' => ['value_type' => [ITEM_VALUE_TYPE_FLOAT, ITEM_VALUE_TYPE_UINT64]],
			'limit' => self::MAX_ITEMS
		];

		if (!$this->isTemplateDashboard() && $f['override_hostid']) {
			$src_items = API::Item()->get([
				'output' => ['key_'],
				'itemids' => $f['itemids'],
				'webitems' => true
			]);

			if (!$src_items) {
				return [];
			}

			$options['hostids'] = $f['override_hostid'];
			$options['filter']['key_'] = array_column($src_items, 'key_');
			$order = array_flip(array_column($src_items, 'key_'));
			$order_field = 'key_';
		}
		else {
			$options['itemids'] = $f['itemids'];
			$order = array_flip($f['itemids']);
			$order_field = 'itemid';
		}

		$items = CArrayHelper::renameObjectsKeys(API::Item()->get($options), [$name_field => 'name']);

		usort($items, static function (array $a, array $b) use ($order, $order_field): int {
			return ($order[$a[$order_field]] ?? PHP_INT_MAX) <=> ($order[$b[$order_field]] ?? PHP_INT_MAX);
		});

		return $items;
	}

	/**
	 * Ítems numéricos activos que coinciden con los patrones (acepta *), filtrados por grupos, equipos,
	 * etiquetas y mantenimiento. Ordenados por equipo y nombre.
	 */
	private function getItemsByPatterns(): array {
		$f = $this->fields_values;
		$is_template = $this->isTemplateDashboard();

		if ($is_template && !$f['hostids']) {
			return [];
		}

		$host_options = ['output' => [], 'monitored_hosts' => true, 'preservekeys' => true];
		$filter_hosts = false;

		if (!$is_template && $f['groupids']) {
			$host_options['groupids'] = getSubGroups($f['groupids']);
			$filter_hosts = true;
		}

		if ($f['hostids']) {
			$host_options['hostids'] = $f['hostids'];
			$filter_hosts = true;
		}

		if (!$is_template && $f['host_tags']) {
			$host_options['evaltype'] = $f['evaltype_host'];
			$host_options['tags'] = $f['host_tags'];
			$filter_hosts = true;
		}

		if ((int) $f['maintenance'] !== 1) {
			$host_options['filter'] = ['maintenance_status' => HOST_MAINTENANCE_STATUS_OFF];
			$filter_hosts = true;
		}

		$hostids = null;

		if ($filter_hosts) {
			$hostids = array_keys(API::Host()->get($host_options));

			if (!$hostids) {
				return [];
			}
		}

		$name_field = $is_template ? 'name' : 'name_resolved';
		$patterns = in_array('*', $f['items'], true) ? null : $f['items'];

		$items = API::Item()->get([
			'output' => ['itemid', 'hostid', 'key_', $name_field, 'value_type', 'units'],
			'selectHosts' => ['name'],
			'hostids' => $hostids,
			'webitems' => true,
			'monitored' => true,
			'evaltype' => $f['evaltype_item'],
			'tags' => $f['item_tags'] ?: null,
			'search' => $patterns !== null ? [$name_field => $patterns] : null,
			'searchWildcardsEnabled' => true,
			'searchByAny' => true,
			'filter' => [
				'status' => ITEM_STATUS_ACTIVE,
				'value_type' => [ITEM_VALUE_TYPE_FLOAT, ITEM_VALUE_TYPE_UINT64]
			]
		]);

		$items = CArrayHelper::renameObjectsKeys($items, [$name_field => 'name']);

		foreach ($items as &$item) {
			$item['host_name'] = $item['hosts'][0]['name'] ?? '';
		}
		unset($item);

		CArrayHelper::sort($items, ['host_name', 'name']);

		$this->total_items = count($items);

		return array_slice($items, 0, self::MAX_ITEMS);
	}

	/**
	 * Umbrales como [[valor, color], ...] de menor a mayor. Acepta sufijos (10M, 1G, 5m).
	 */
	private function parseThresholds(string $units): array {
		$parser = new CNumberParser([
			'with_size_suffix' => true,
			'with_time_suffix' => true,
			'is_binary_size' => isBinaryUnits($units)
		]);

		$result = [];

		foreach ($this->fields_values['thresholds'] as $threshold) {
			if ($parser->parse($threshold['threshold']) === CParser::PARSE_SUCCESS) {
				$result[] = [$parser->calcValue(), $threshold['color']];
			}
		}

		usort($result, static fn(array $a, array $b): int => $a[0] <=> $b[0]);

		return $result;
	}

	/**
	 * Color del umbral más alto que el valor alcanzó, o el color base.
	 */
	private function colorFor(float $value, array $thresholds): string {
		$color = $this->fields_values['base_color'] !== '' ? $this->fields_values['base_color'] : '1E9E4A';

		foreach ($thresholds as [$threshold, $threshold_color]) {
			if ($value < $threshold) {
				break;
			}

			$color = $threshold_color;
		}

		return $color;
	}

	/**
	 * Tramos de color de la escala en %: [[desde, hasta, color], ...]. Sirven para las marcas de umbral y
	 * para pintar las barras con degradado o LCD.
	 */
	private function colorStops(array $thresholds, float $min, float $max): array {
		$color = $this->fields_values['base_color'] !== '' ? $this->fields_values['base_color'] : '1E9E4A';
		$from = 0.0;
		$stops = [];

		foreach ($thresholds as [$threshold, $threshold_color]) {
			$at = round(max(0, min(1, ($threshold - $min) / ($max - $min))) * 100, 2);

			if ($at > $from) {
				$stops[] = [$from, $at, $color];
				$from = $at;
			}

			$color = $threshold_color;
		}

		$stops[] = [$from, 100.0, $color];

		return $stops;
	}

	private function format(float $value, string $units): array {
		$raw = convertUnitsRaw([
			'value' => (string) $value,
			'units' => $units,
			'decimals' => (int) $this->fields_values['decimals'],
			'decimals_exact' => true
		]);

		return ['number' => (string) $raw['value'], 'units' => (string) $raw['units']];
	}

	private function getLabel(array $item): string {
		$host = $item['hosts'][0]['name'] ?? '';

		switch ((int) $this->fields_values['row_label']) {
			case Widget::LABEL_ITEM:
				return $item['name'];

			case Widget::LABEL_HOST_ITEM:
				return $host.NAME_DELIMITER.$item['name'];

			default:
				return $host;
		}
	}
}
