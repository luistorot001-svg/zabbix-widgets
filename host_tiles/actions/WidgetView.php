<?php declare(strict_types = 0);

namespace Modules\HostTiles\Actions;

use API,
	CArrayHelper,
	CControllerDashboardWidgetView,
	CControllerResponseData,
	CNumberParser,
	CParser,
	CSettingsHelper,
	CUrl,
	CValueMapHelper,
	Manager;

use Modules\HostTiles\Widget;

class WidgetView extends CControllerDashboardWidgetView {

	// Máximo de celdas dibujadas.
	private const MAX_TILES = 300;

	private int $total_items = 0;

	protected function doAction(): void {
		$f = $this->fields_values;

		$output = [
			'name' => $this->getInput('name', $this->widget->getDefaultName()),
			'user' => [
				'debug_mode' => $this->getDebugMode()
			]
		];

		$items = $this->getItems();

		if (!$items) {
			$output['error'] = _('No data found');
			$this->setResponse(new CControllerResponseData($output));

			return;
		}

		$history_period = timeUnitToSeconds(CSettingsHelper::get(CSettingsHelper::HISTORY_PERIOD));
		$last_values = Manager::History()->getLastValues($items, 1, $history_period);

		$thresholds = $this->parseThresholds();
		$hosts = $this->getHostsForMacros($items);
		$tiles = [];

		foreach ($items as $item) {
			$last = $last_values[$item['itemid']][0] ?? null;
			$is_numeric = in_array($item['value_type'], [ITEM_VALUE_TYPE_FLOAT, ITEM_VALUE_TYPE_UINT64]);
			$host = $hosts[$item['hostid']] ?? ['host' => '', 'name' => $item['host_name']];

			$color = $f['base_color'];

			if ($last !== null && $is_numeric) {
				$color = $this->colorFor((float) $last['value'], $thresholds);
			}

			$labels = [];

			foreach (Widget::LABELS as $label) {
				if ((int) $f['show_'.$label] !== 1) {
					continue;
				}

				$value = $last !== null
					? $this->formatValue($item, (string) $last['value'], $is_numeric, $label)
					: null;

				if ((int) $f[$label.'_type'] === Widget::LABEL_TYPE_VALUE) {
					$labels[] = [
						'kind' => 'value',
						'text' => $value ?? Widget::t('Sin datos', 'No data'),
						'nodata' => $value === null
					];
				}
				else {
					$labels[] = [
						'kind' => 'text',
						'text' => $this->resolveMacros((string) $f[$label.'_text'], $item, $host,
							$value ?? Widget::t('Sin datos', 'No data')
						),
						'nodata' => false
					];
				}

				$labels[count($labels) - 1] += [
					'pos' => $label,
					'size' => (int) $f[$label.'_size_type'] === Widget::SIZE_CUSTOM ? (int) $f[$label.'_size'] : 0,
					'bold' => (int) $f[$label.'_bold'] === 1,
					'color' => $f[$label.'_color']
				];
			}

			$plain = $last !== null ? $this->formatValue($item, (string) $last['value'], $is_numeric, null) : null;

			$tiles[] = [
				'labels' => $labels,
				'nodata' => $last === null,
				'color' => $color,
				'text_color' => $color !== '' ? self::contrastColor($color) : '',
				'title' => $item['host_name']."\n".$item['name']."\n".($plain ?? Widget::t('Sin datos', 'No data'))
					.($last !== null ? "\n".zbx_date2str(DATE_TIME_FORMAT_SECONDS, $last['clock']) : ''),
				'url' => (new CUrl('history.php'))
					->setArgument('action', $is_numeric ? HISTORY_GRAPH : HISTORY_VALUES)
					->setArgument('itemids[]', $item['itemid'])
					->getUrl()
			];
		}

		$output['tiles'] = [
			'items' => $tiles,
			'shape' => (int) $f['shape'],
			'rounding' => (int) $f['rounding'],
			'spacing' => (int) $f['spacing'],
			'name_fit' => (int) $f['name_fit'],
			'truncated' => $this->total_items > self::MAX_TILES
				? Widget::t('Se muestran '.self::MAX_TILES.' de '.$this->total_items.' ítems.',
					'Showing '.self::MAX_TILES.' of '.$this->total_items.' items.'
				)
				: null
		];

		$this->setResponse(new CControllerResponseData($output));
	}

	/**
	 * Ítems activos que coinciden con los patrones (acepta *), filtrados por grupos (con subgrupos), equipos,
	 * etiquetas y mantenimiento. Ordenados por equipo y nombre.
	 */
	private function getItems(): array {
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
			'selectValueMap' => ['mappings'],
			'hostids' => $hostids,
			'webitems' => true,
			'monitored' => true,
			'evaltype' => $f['evaltype_item'],
			'tags' => $f['item_tags'] ?: null,
			'search' => $patterns !== null ? [$name_field => $patterns] : null,
			'searchWildcardsEnabled' => true,
			'searchByAny' => true,
			'filter' => ['status' => ITEM_STATUS_ACTIVE]
		]);

		$items = CArrayHelper::renameObjectsKeys($items, [$name_field => 'name']);

		foreach ($items as &$item) {
			$item['host_name'] = $item['hosts'][0]['name'] ?? '';
		}
		unset($item);

		CArrayHelper::sort($items, ['host_name', 'name']);

		$this->total_items = count($items);

		return array_slice($items, 0, self::MAX_TILES);
	}

	/**
	 * Umbrales como [[valor, color], ...] de menor a mayor. Acepta sufijos (10M, 1G, 5m).
	 */
	private function parseThresholds(): array {
		$parser = new CNumberParser(['with_size_suffix' => true, 'with_time_suffix' => true]);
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
	 * Color del umbral más alto que el valor alcanzó, o el color de fondo si no alcanzó ninguno. Con
	 * "Interpolar colores", entre dos umbrales el color se mezcla según qué tan cerca está de cada uno.
	 */
	private function colorFor(float $value, array $thresholds): string {
		$color = $this->fields_values['base_color'];

		if (!$thresholds || $value < $thresholds[0][0]) {
			return $color;
		}

		$count = count($thresholds);

		for ($i = 0; $i < $count; $i++) {
			[$threshold, $threshold_color] = $thresholds[$i];

			if ($value < $threshold) {
				break;
			}

			$color = $threshold_color;

			if ((int) $this->fields_values['interpolation'] === 1 && $i + 1 < $count
					&& $value < $thresholds[$i + 1][0]) {
				$ratio = ($value - $threshold) / ($thresholds[$i + 1][0] - $threshold);

				return self::mixColors($threshold_color, $thresholds[$i + 1][1], $ratio);
			}
		}

		return $color;
	}

	private static function mixColors(string $from, string $to, float $ratio): string {
		$result = '';

		for ($i = 0; $i < 6; $i += 2) {
			$a = hexdec(substr($from, $i, 2));
			$b = hexdec(substr($to, $i, 2));
			$result .= sprintf('%02X', (int) round($a + ($b - $a) * $ratio));
		}

		return $result;
	}

	/**
	 * Valor con su mapeo de valores o, si es numérico, con los decimales y unidades de la etiqueta. Sin
	 * etiqueta ($label null) usa 2 decimales y las unidades del ítem (para el texto al pasar el mouse).
	 */
	private function formatValue(array $item, string $value, bool $is_numeric, ?string $label): string {
		$mapped = CValueMapHelper::getMappedValue($item['value_type'], $value, $item['valuemap']);

		if ($mapped !== false) {
			return (string) $mapped;
		}

		if (!$is_numeric) {
			return mb_strlen($value) > 60 ? mb_substr($value, 0, 60).'…' : $value;
		}

		$f = $this->fields_values;
		$show_units = $label === null || (int) $f[$label.'_units_show'] === 1;
		$units = $label !== null && $f[$label.'_units'] !== '' ? $f[$label.'_units'] : $item['units'];

		$raw = convertUnitsRaw([
			'value' => $value,
			'units' => $show_units ? $units : '',
			'decimals' => $label !== null ? (int) $f[$label.'_decimals'] : 2,
			'decimals_exact' => true
		]);

		$number = (string) $raw['value'];
		$units = trim((string) $raw['units']);

		if ($units === '') {
			return $number;
		}

		return $label !== null && (int) $f[$label.'_units_pos'] === Widget::UNITS_BEFORE
			? $units.' '.$number
			: $number.' '.$units;
	}

	/**
	 * Datos de los equipos para las macros: nombre técnico, descripción, interfaz principal e inventario.
	 */
	private function getHostsForMacros(array $items): array {
		$texts = '';

		foreach (Widget::LABELS as $label) {
			$texts .= (string) $this->fields_values[$label.'_text'];
		}

		if (!preg_match('/\{(HOST|INVENTORY)\./', $texts)) {
			return [];
		}

		return API::Host()->get([
			'output' => ['hostid', 'host', 'name', 'description'],
			'selectInterfaces' => ['ip', 'dns', 'useip', 'main', 'type'],
			'selectInventory' => strpos($texts, '{INVENTORY.') !== false ? API_OUTPUT_EXTEND : null,
			'hostids' => array_unique(array_column($items, 'hostid')),
			'preservekeys' => true
		]);
	}

	/**
	 * Macros soportadas: {HOST.NAME}, {HOST.HOST}, {HOST.IP}, {HOST.DNS}, {HOST.CONN}, {HOST.DESCRIPTION},
	 * {ITEM.NAME}, {ITEM.KEY}, {ITEM.VALUE}, {ITEM.LASTVALUE}, {ITEM.UNITS} e {INVENTORY.*}
	 * (por ejemplo {INVENTORY.LOCATION} o {INVENTORY.SITE.CITY}).
	 */
	private function resolveMacros(string $text, array $item, array $host, string $value): string {
		$interface = null;

		foreach ($host['interfaces'] ?? [] as $candidate) {
			if ((int) $candidate['main'] === INTERFACE_PRIMARY
					&& ($interface === null || (int) $candidate['type'] === INTERFACE_TYPE_AGENT)) {
				$interface = $candidate;
			}
		}

		$macros = [
			'{HOST.NAME}' => $item['host_name'],
			'{HOST.HOST}' => $host['host'] ?? '',
			'{HOST.IP}' => $interface['ip'] ?? '',
			'{HOST.DNS}' => $interface['dns'] ?? '',
			'{HOST.CONN}' => $interface !== null
				? ((int) $interface['useip'] === INTERFACE_USE_IP ? $interface['ip'] : $interface['dns'])
				: '',
			'{HOST.DESCRIPTION}' => $host['description'] ?? '',
			'{ITEM.NAME}' => $item['name'],
			'{ITEM.KEY}' => $item['key_'],
			'{ITEM.VALUE}' => $value,
			'{ITEM.LASTVALUE}' => $value,
			'{ITEM.UNITS}' => $item['units']
		];

		$text = strtr($text, $macros);

		if (is_array($host['inventory'] ?? null)) {
			$text = preg_replace_callback('/\{INVENTORY\.([A-Z0-9.]+)\}/', static function (array $m) use ($host) {
				$field = strtolower(str_replace('.', '_', $m[1]));

				return array_key_exists($field, $host['inventory']) ? (string) $host['inventory'][$field] : $m[0];
			}, $text);
		}

		return trim($text);
	}

	/**
	 * Texto blanco o casi negro, el que se lea mejor sobre el color dado (luminancia relativa).
	 */
	private static function contrastColor(string $hex): string {
		$channel = static function (string $part): float {
			$c = hexdec($part) / 255;

			return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
		};

		$l = 0.2126 * $channel(substr($hex, 0, 2)) + 0.7152 * $channel(substr($hex, 2, 2))
			+ 0.0722 * $channel(substr($hex, 4, 2));

		return $l > 0.4 ? '1F2328' : 'FFFFFF';
	}
}
