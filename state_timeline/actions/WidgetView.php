<?php declare(strict_types = 0);

namespace Modules\StateTimeline\Actions;

use API,
	CArrayHelper,
	CControllerDashboardWidgetView,
	CControllerResponseData,
	CValueMapHelper;

use Modules\StateTimeline\Widget;

class WidgetView extends CControllerDashboardWidgetView {

	// Máximo de filas, para no cargar el dashboard.
	private const MAX_ROWS = 50;

	// Ítems encontrados antes de cortar a MAX_ROWS (solo con patrones).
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
			$output['error'] = _('No permissions to referred object or it does not exist!');
			$this->setResponse(new CControllerResponseData($output));

			return;
		}

		$period = in_array((int) $f['period'], Widget::PERIODS) ? (int) $f['period'] : 86400;
		$time_to = time();
		$time_from = $time_to - $period;

		$up = self::parseList($f['up_values']);
		$down = self::parseList($f['down_values']);
		$gap = (int) $f['gap_minutes'] * 60;

		$rows = [];

		foreach ($items as $item) {
			$samples = $this->getSamples($item, $time_from, $time_to);
			$segments = self::buildSegments($item, $samples, $up, $down, $time_from, $time_to, $gap);

			$rows[] = [
				'label' => $this->getRowLabel($item),
				'url' => (new \CUrl('history.php'))
					->setArgument('action', HISTORY_VALUES)
					->setArgument('itemids[]', $item['itemid'])
					->getUrl(),
				'segments' => $this->describeSegments($segments, $time_from, $period),
				'percent' => self::upPercent($segments)
			];
		}

		$output['timeline'] = [
			'rows' => $rows,
			'show_percent' => (int) $f['show_percent'] === 1,
			'axis' => (int) $f['show_axis'] === 1 ? self::axisTicks($time_from, $time_to) : null,
			'row_height' => (int) $f['row_height'],
			'colors' => [
				Widget::STATE_UP => $f['up_color'],
				Widget::STATE_DOWN => $f['down_color'],
				Widget::STATE_OTHER => $f['other_color'],
				Widget::STATE_NODATA => $f['nodata_color']
			],
			'truncated' => $this->total_items > self::MAX_ROWS
				? Widget::t(
					'Se muestran '.self::MAX_ROWS.' de '.$this->total_items.' ítems. Afina los patrones o filtros.',
					'Showing '.self::MAX_ROWS.' of '.$this->total_items.' items. Narrow the patterns or filters.'
				)
				: null
		];

		$this->setResponse(new CControllerResponseData($output));
	}

	/**
	 * Ítems configurados. Con "Override host" toma los ítems con las mismas claves en ese equipo.
	 */
	private function getItems(): array {
		if ((int) $this->fields_values['source'] === Widget::SOURCE_PATTERNS) {
			return $this->getItemsByPatterns();
		}

		$f = $this->fields_values;
		$resolve_macros = !$this->isTemplateDashboard() || $f['override_hostid'];

		$options = [
			'output' => ['itemid', 'hostid', 'key_', $resolve_macros ? 'name_resolved' : 'name', 'value_type'],
			'selectHosts' => ['name'],
			'selectValueMap' => ['mappings'],
			'webitems' => true,
			'filter' => ['value_type' => [ITEM_VALUE_TYPE_FLOAT, ITEM_VALUE_TYPE_UINT64, ITEM_VALUE_TYPE_STR,
				ITEM_VALUE_TYPE_TEXT
			]],
			'limit' => self::MAX_ROWS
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

		$items = API::Item()->get($options);

		if ($resolve_macros) {
			$items = CArrayHelper::renameObjectsKeys($items, ['name_resolved' => 'name']);
		}

		// Mismo orden en que se eligieron los ítems en el formulario.
		usort($items, static function (array $a, array $b) use ($order, $order_field): int {
			return ($order[$a[$order_field]] ?? PHP_INT_MAX) <=> ($order[$b[$order_field]] ?? PHP_INT_MAX);
		});

		return $items;
	}

	/**
	 * Ítems activos cuyos nombres coinciden con los patrones (acepta *), filtrados por grupos, equipos,
	 * etiquetas y mantenimiento. Ordenados por equipo y nombre.
	 */
	private function getItemsByPatterns(): array {
		$f = $this->fields_values;
		$is_template = $this->isTemplateDashboard();

		if ($is_template && !$f['hostids']) {
			return [];
		}

		$host_options = [
			'output' => [],
			'monitored_hosts' => true,
			'preservekeys' => true
		];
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
			'output' => ['itemid', 'hostid', 'key_', $name_field, 'value_type'],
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
			'filter' => [
				'status' => ITEM_STATUS_ACTIVE,
				'value_type' => [ITEM_VALUE_TYPE_FLOAT, ITEM_VALUE_TYPE_UINT64, ITEM_VALUE_TYPE_STR,
					ITEM_VALUE_TYPE_TEXT
				]
			]
		]);

		$items = CArrayHelper::renameObjectsKeys($items, [$name_field => 'name']);

		foreach ($items as &$item) {
			$item['host_name'] = $item['hosts'][0]['name'] ?? '';
		}
		unset($item);

		CArrayHelper::sort($items, ['host_name', 'name']);

		$this->total_items = count($items);

		return array_slice($items, 0, self::MAX_ROWS);
	}

	/**
	 * Valores del periodo en orden, más el último valor anterior al periodo (para saber cómo empezó).
	 */
	private function getSamples(array $item, int $time_from, int $time_to): array {
		$before = API::History()->get([
			'output' => ['clock', 'value'],
			'history' => $item['value_type'],
			'itemids' => [$item['itemid']],
			'time_till' => $time_from - 1,
			'sortfield' => 'clock',
			'sortorder' => ZBX_SORT_DOWN,
			'limit' => 1
		]);

		$samples = API::History()->get([
			'output' => ['clock', 'value'],
			'history' => $item['value_type'],
			'itemids' => [$item['itemid']],
			'time_from' => $time_from,
			'time_till' => $time_to,
			'sortfield' => 'clock',
			'sortorder' => ZBX_SORT_UP
		]);

		return array_merge($before, $samples);
	}

	/**
	 * Arma tramos [from, to, state, value]. Cada valor dura hasta el siguiente; si el siguiente tarda más que
	 * el hueco permitido, el resto queda "sin datos". Tramos seguidos con el mismo estado se juntan.
	 */
	private static function buildSegments(array $item, array $samples, array $up, array $down, int $time_from,
			int $time_to, int $gap): array {
		$segments = [];
		$count = count($samples);

		for ($i = 0; $i < $count; $i++) {
			$clock = (int) $samples[$i]['clock'];
			$next = $i + 1 < $count ? (int) $samples[$i + 1]['clock'] : $time_to;
			$value = (string) $samples[$i]['value'];
			$mapped = CValueMapHelper::getMappedValue($item['value_type'], $value, $item['valuemap']);
			$state = self::stateOf($value, $mapped === false ? null : (string) $mapped, $up, $down);
			$text = $mapped !== false ? $mapped.' ('.$value.')' : $value;

			$end = min($next, $clock + $gap);

			self::addSegment($segments, max($clock, $time_from), min($end, $time_to), $state, $text);

			if ($end < $next) {
				self::addSegment($segments, max($end, $time_from), min($next, $time_to), Widget::STATE_NODATA, '');
			}
		}

		// Sin datos al inicio (antes del primer valor) o periodo vacío.
		$first = $segments ? $segments[0]['from'] : $time_to;

		if ($first > $time_from) {
			array_unshift($segments, [
				'from' => $time_from,
				'to' => $first,
				'state' => Widget::STATE_NODATA,
				'value' => ''
			]);
		}

		return $segments;
	}

	private static function addSegment(array &$segments, int $from, int $to, string $state, string $value): void {
		if ($to <= $from) {
			return;
		}

		$last = count($segments) - 1;

		if ($last >= 0 && $segments[$last]['state'] === $state && $segments[$last]['to'] >= $from) {
			$segments[$last]['to'] = max($segments[$last]['to'], $to);

			// Un tramo "otro valor" guarda el último valor que vio.
			if ($state === Widget::STATE_OTHER) {
				$segments[$last]['value'] = $value;
			}

			return;
		}

		$segments[] = ['from' => $from, 'to' => $to, 'state' => $state, 'value' => $value];
	}

	/**
	 * UP si está en la lista UP. DOWN si está en la lista DOWN o si esa lista está vacía. Si no, "otro".
	 */
	private static function stateOf(string $value, ?string $mapped, array $up, array $down): string {
		if (self::matches($value, $mapped, $up)) {
			return Widget::STATE_UP;
		}

		if (!$down || self::matches($value, $mapped, $down)) {
			return Widget::STATE_DOWN;
		}

		return Widget::STATE_OTHER;
	}

	private static function parseList(string $list): array {
		return array_values(array_filter(array_map('trim', explode(',', $list)), 'strlen'));
	}

	/**
	 * Números se comparan como número (1 = 1.0) y el texto sin distinguir mayúsculas, también contra el mapeo.
	 */
	private static function matches(string $value, ?string $mapped, array $list): bool {
		$value = trim($value);

		foreach ($list as $expected) {
			if (is_numeric($expected) && is_numeric($value) && (float) $expected == (float) $value) {
				return true;
			}

			if (mb_strtolower($expected) === mb_strtolower($value)) {
				return true;
			}

			if ($mapped !== null && mb_strtolower($expected) === mb_strtolower(trim($mapped))) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Posición (%) y texto de ayuda de cada tramo.
	 */
	private function describeSegments(array $segments, int $time_from, int $period): array {
		$names = [
			Widget::STATE_UP => 'UP',
			Widget::STATE_DOWN => 'DOWN',
			Widget::STATE_OTHER => Widget::t('Otro', 'Other'),
			Widget::STATE_NODATA => Widget::t('Sin datos', 'No data')
		];

		$result = [];

		foreach ($segments as $s) {
			$hint = $names[$s['state']];

			if ($s['value'] !== '') {
				$hint .= ': '.(mb_strlen($s['value']) > 60 ? mb_substr($s['value'], 0, 60).'…' : $s['value']);
			}

			$hint .= "\n".zbx_date2str(DATE_TIME_FORMAT, $s['from']).' – '.zbx_date2str(DATE_TIME_FORMAT, $s['to'])
				.' ('.Widget::duration($s['to'] - $s['from']).')';

			$result[] = [
				'state' => $s['state'],
				'left' => round(($s['from'] - $time_from) / $period * 100, 3),
				'width' => round(($s['to'] - $s['from']) / $period * 100, 3),
				'hint' => $hint
			];
		}

		return $result;
	}

	/**
	 * % del tiempo con datos que estuvo UP. null si no hubo datos.
	 */
	private static function upPercent(array $segments): ?string {
		$up = 0;
		$known = 0;

		foreach ($segments as $s) {
			if ($s['state'] === Widget::STATE_NODATA) {
				continue;
			}

			$known += $s['to'] - $s['from'];

			if ($s['state'] === Widget::STATE_UP) {
				$up += $s['to'] - $s['from'];
			}
		}

		if ($known == 0) {
			return null;
		}

		$percent = $up / $known * 100;

		// 99.99 en vez de redondear a 100 cuando hubo una caída corta.
		return $percent < 100 && $percent >= 99.995 ? '99.99 %' : sprintf('%.2f %%', floor($percent * 100) / 100);
	}

	/**
	 * Marcas del eje: unas 6, en horas redondas (o días a medianoche en periodos largos).
	 */
	private static function axisTicks(int $time_from, int $time_to): array {
		$period = $time_to - $time_from;
		$steps = [600, 1800, 3600, 7200, 10800, 21600, 43200, 86400, 172800, 432000, 604800];
		$step = end($steps);

		foreach ($steps as $candidate) {
			if ($period / $candidate <= 7) {
				$step = $candidate;
				break;
			}
		}

		$offset = (int) date('Z', $time_from);
		$tick = $time_from - (($time_from + $offset) % $step) + $step;
		$format = $step >= 86400 ? 'd.m' : 'H:i';
		$ticks = [];

		for (; $tick < $time_to; $tick += $step) {
			$ticks[] = [
				'left' => round(($tick - $time_from) / $period * 100, 3),
				'text' => date($format, $tick)
			];
		}

		return $ticks;
	}

	private function getRowLabel(array $item): string {
		$host = $item['hosts'][0]['name'] ?? '';

		switch ((int) $this->fields_values['row_label']) {
			case Widget::LABEL_ITEM:
				return $item['name'];

			case Widget::LABEL_HOST:
				return $host;

			default:
				return $host.NAME_DELIMITER.$item['name'];
		}
	}
}
