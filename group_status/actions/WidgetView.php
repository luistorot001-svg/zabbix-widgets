<?php declare(strict_types = 0);

namespace Modules\GroupStatus\Actions;

use API,
	CArrayHelper,
	CControllerDashboardWidgetView,
	CControllerResponseData,
	CSeverityHelper,
	CUrl;

use Modules\GroupStatus\Widget;

class WidgetView extends CControllerDashboardWidgetView {

	// Máximo de tarjetas y de equipos revisados, para no cargar el dashboard.
	private const MAX_TILES = 100;
	private const MAX_HOSTS = 10000;

	protected function doAction(): void {
		$f = $this->fields_values;

		$output = [
			'name' => $this->getInput('name', $this->widget->getDefaultName()),
			'user' => [
				'debug_mode' => $this->getDebugMode()
			]
		];

		$hosts = $this->getHosts();
		$tiles = (int) $f['show_by'] === Widget::BY_HOST ? $this->tilesByHost($hosts) : $this->tilesByGroup($hosts);

		$this->addProblems($tiles, array_keys($hosts));
		$this->sortTiles($tiles);

		$show = array_flip($f['show']);
		$min_severity = (int) $f['min_severity'];
		$result = [];

		foreach (array_slice($tiles, 0, self::MAX_TILES) as $tile) {
			$result[] = $this->describeTile($tile, $show, $min_severity);
		}

		$output['status'] = [
			'tiles' => $result,
			'style' => (int) $f['style'],
			'tile_width' => (int) $f['tile_width'],
			'empty_text' => Widget::t('No hay grupos ni equipos que coincidan con el filtro.',
				'No host groups or hosts match the filter.'
			),
			'truncated' => count($tiles) > self::MAX_TILES
				? Widget::t('Se muestran '.self::MAX_TILES.' de '.count($tiles).' tarjetas.',
					'Showing '.self::MAX_TILES.' of '.count($tiles).' tiles.'
				)
				: null
		];

		$this->setResponse(new CControllerResponseData($output));
	}

	/**
	 * Equipos monitoreados que cumplen los filtros, con sus grupos: [hostid => host].
	 */
	private function getHosts(): array {
		$f = $this->fields_values;

		$options = [
			'output' => ['hostid', 'name'],
			'selectHostGroups' => ['groupid', 'name'],
			'monitored_hosts' => true,
			'preservekeys' => true,
			'limit' => self::MAX_HOSTS
		];

		if ($f['groupids']) {
			$options['groupids'] = (int) $f['subgroups'] === 1 ? getSubGroups($f['groupids']) : $f['groupids'];
		}

		if ($f['hostids']) {
			$options['hostids'] = $f['hostids'];
		}

		if ($f['host_tags']) {
			$options['evaltype'] = $f['evaltype_host'];
			$options['tags'] = $f['host_tags'];
		}

		return API::Host()->get($options);
	}

	/**
	 * Una tarjeta por grupo. Si se eligieron grupos, son esos (con sus subgrupos si está marcado);
	 * si no, cada grupo que tenga alguno de los equipos filtrados.
	 */
	private function tilesByGroup(array $hosts): array {
		$f = $this->fields_values;
		$tiles = [];

		if ($f['groupids']) {
			$groups = API::HostGroup()->get([
				'output' => ['groupid', 'name'],
				'groupids' => $f['groupids'],
				'preservekeys' => true
			]);

			foreach ($groups as $groupid => $group) {
				$member_groupids = array_flip(
					(int) $f['subgroups'] === 1 ? getSubGroups([$groupid]) : [$groupid]
				);

				$tiles[$groupid] = [
					'name' => $group['name'],
					'groupids' => array_keys($member_groupids),
					'hostids' => []
				];

				foreach ($hosts as $hostid => $host) {
					foreach ($host['hostgroups'] as $host_group) {
						if (array_key_exists($host_group['groupid'], $member_groupids)) {
							$tiles[$groupid]['hostids'][] = $hostid;
							break;
						}
					}
				}
			}
		}
		else {
			foreach ($hosts as $hostid => $host) {
				foreach ($host['hostgroups'] as $host_group) {
					$groupid = $host_group['groupid'];

					if (!array_key_exists($groupid, $tiles)) {
						$tiles[$groupid] = [
							'name' => $host_group['name'],
							'groupids' => [$groupid],
							'hostids' => []
						];
					}

					$tiles[$groupid]['hostids'][] = $hostid;
				}
			}
		}

		return $tiles;
	}

	private function tilesByHost(array $hosts): array {
		$tiles = [];

		foreach ($hosts as $hostid => $host) {
			$tiles[$hostid] = [
				'name' => $host['name'],
				'hostid' => $hostid,
				'hostids' => [$hostid]
			];
		}

		return $tiles;
	}

	/**
	 * Agrega a cada tarjeta sus problemas activos: conteo por severidad, la peor severidad y los equipos con
	 * problemas. Un problema de un trigger con varios equipos cuenta para cada equipo.
	 */
	private function addProblems(array &$tiles, array $hostids): void {
		foreach ($tiles as &$tile) {
			$tile['counts'] = [];
			$tile['worst'] = null;
			$tile['problem_hosts'] = 0;
		}
		unset($tile);

		if (!$hostids) {
			return;
		}

		$f = $this->fields_values;

		$options = [
			'output' => ['eventid', 'objectid', 'severity'],
			'source' => EVENT_SOURCE_TRIGGERS,
			'object' => EVENT_OBJECT_TRIGGER,
			'hostids' => $hostids,
			'severities' => range((int) $f['min_severity'], TRIGGER_SEVERITY_COUNT - 1),
			'symptom' => false
		];

		if ((int) $f['include_ack'] !== 1) {
			$options['acknowledged'] = false;
		}

		if ((int) $f['include_suppressed'] !== 1) {
			$options['suppressed'] = false;
		}

		$problems = API::Problem()->get($options);

		if (!$problems) {
			return;
		}

		$triggers = API::Trigger()->get([
			'output' => [],
			'selectHosts' => ['hostid'],
			'triggerids' => array_unique(array_column($problems, 'objectid')),
			'preservekeys' => true
		]);

		// Problemas por equipo: [hostid => [severidad, ...]].
		$by_host = [];

		foreach ($problems as $problem) {
			foreach ($triggers[$problem['objectid']]['hosts'] ?? [] as $host) {
				$by_host[$host['hostid']][] = (int) $problem['severity'];
			}
		}

		foreach ($tiles as &$tile) {
			foreach ($tile['hostids'] as $hostid) {
				if (!array_key_exists($hostid, $by_host)) {
					continue;
				}

				$tile['problem_hosts']++;

				foreach ($by_host[$hostid] as $severity) {
					$tile['counts'][$severity] = ($tile['counts'][$severity] ?? 0) + 1;
					$tile['worst'] = max($tile['worst'] ?? $severity, $severity);
				}
			}
		}
		unset($tile);
	}

	private function sortTiles(array &$tiles): void {
		foreach ($tiles as &$tile) {
			$tile['sort_name'] = $this->tileName($tile);
			$tile['sort_worst'] = $tile['worst'] ?? -1;
		}
		unset($tile);

		if ((int) $this->fields_values['sort_by'] === Widget::SORT_SEVERITY) {
			CArrayHelper::sort($tiles, [
				['field' => 'sort_worst', 'order' => ZBX_SORT_DOWN],
				'sort_name'
			]);
		}
		else {
			CArrayHelper::sort($tiles, ['sort_name']);
		}

		$tiles = array_values($tiles);
	}

	private function tileName(array $tile): string {
		if (array_key_exists('groupids', $tile) && (int) $this->fields_values['short_names'] === 1) {
			$parts = explode('/', $tile['name']);

			return end($parts);
		}

		return $tile['name'];
	}

	private function describeTile(array $tile, array $show, int $min_severity): array {
		$f = $this->fields_values;
		$total = count($tile['hostids']);

		if ($tile['worst'] !== null) {
			$color = CSeverityHelper::getColor($tile['worst']);
			$state = CSeverityHelper::getName($tile['worst']);
		}
		elseif ($total == 0) {
			$color = $f['empty_color'];
			$state = Widget::t('Sin equipos', 'No hosts');
		}
		else {
			$color = $f['ok_color'];
			$state = $f['ok_text'];
		}

		$counts = [];

		if (array_key_exists(Widget::SHOW_COUNTS, $show)) {
			krsort($tile['counts']);

			foreach ($tile['counts'] as $severity => $count) {
				$counts[] = [
					'count' => $count,
					'name' => CSeverityHelper::getName($severity),
					'color' => CSeverityHelper::getColor($severity)
				];
			}
		}

		$url = (new CUrl('zabbix.php'))
			->setArgument('action', 'problem.view')
			->setArgument('filter_set', '1')
			->setArgument('severities', range($min_severity, TRIGGER_SEVERITY_COUNT - 1));

		if (array_key_exists('hostid', $tile)) {
			$url->setArgument('hostids', [$tile['hostid']]);
		}
		else {
			$url->setArgument('groupids', $tile['groupids']);
		}

		return [
			'name' => $this->tileName($tile),
			'full_name' => $tile['name'],
			'state' => $state,
			'has_problems' => $tile['worst'] !== null,
			'color' => $color,
			'counts' => $counts,
			'hosts' => array_key_exists(Widget::SHOW_HOSTS, $show) && $total > 0
				&& !array_key_exists('hostid', $tile)
				? Widget::t(($total - $tile['problem_hosts']).' de '.$total.' equipos OK',
					($total - $tile['problem_hosts']).' of '.$total.' hosts OK'
				)
				: null,
			'url' => $url->getUrl()
		];
	}
}
