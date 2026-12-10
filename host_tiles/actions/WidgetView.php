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
		$tiles = [];

		foreach ($items as $item) {
			$last = $last_values[$item['itemid']][0] ?? null;
			$is_numeric = in_array($item['value_type'], [ITEM_VALUE_TYPE_FLOAT, ITEM_VALUE_TYPE_UINT64]);

			$value = null;
			$color = $f['base_color'];

			if ($last !== null) {
				$value = $this->formatValue($item, (string) $last['value'], $is_numeric);

				if ($is_numeric) {
					$color = $this->colorFor((float) $last['value'], $thresholds);
				}
			}

			$label = $this->getLabel($item);

			$tiles[] = [
				'label' => $label,
				'value' => $value,
				'color' => $color,
				'text_color' => $color !== '' ? self::contrastColor($color) : '',
				'title' => $item['host_name']."\n".$item['name']."\n".($value ?? Widget::t('Sin datos', 'No data'))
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
			'name_fit' => (int) $f['name_fit'],
			'show_name' => (int) $f['show_name'] === 1,
			'show_value' => (int) $f['show_value'] === 1,
			'nodata_text' => Widget::t('Sin datos', 'No data'),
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
			'output' => ['itemid', 'hostid', $name_field, 'value_type', 'units'],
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
	 * Color del umbral más alto que el valor alcanzó, o el color de fondo.
	 */
	private function colorFor(float $value, array $thresholds): string {
		$color = $this->fields_values['base_color'];

		foreach ($thresholds as [$threshold, $threshold_color]) {
			if ($value < $threshold) {
				break;
			}

			$color = $threshold_color;
		}

		return $color;
	}

	/**
	 * Valor con su mapeo de valores, o con unidades y decimales si es numérico.
	 */
	private function formatValue(array $item, string $value, bool $is_numeric): string {
		$mapped = CValueMapHelper::getMappedValue($item['value_type'], $value, $item['valuemap']);

		if ($mapped !== false) {
			return (string) $mapped;
		}

		if (!$is_numeric) {
			return mb_strlen($value) > 60 ? mb_substr($value, 0, 60).'…' : $value;
		}

		$raw = convertUnitsRaw([
			'value' => $value,
			'units' => $this->fields_values['units'] !== '' ? $this->fields_values['units'] : $item['units'],
			'decimals' => (int) $this->fields_values['decimals'],
			'decimals_exact' => true
		]);

		return trim($raw['value'].' '.$raw['units']);
	}

	private function getLabel(array $item): string {
		switch ((int) $this->fields_values['label']) {
			case Widget::LABEL_ITEM:
				return $item['name'];

			case Widget::LABEL_HOST_ITEM:
				return $item['host_name'].NAME_DELIMITER.$item['name'];

			default:
				return $item['host_name'];
		}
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
