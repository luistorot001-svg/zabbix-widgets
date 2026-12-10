<?php declare(strict_types = 0);

namespace Modules\TriggerStatus\Actions;

use API,
	CArrayHelper,
	CControllerDashboardWidgetView,
	CControllerResponseData,
	CSeverityHelper,
	CUrl;

use Modules\TriggerStatus\Widget;

class WidgetView extends CControllerDashboardWidgetView {

	private const STATE_PROBLEM = 'problem';
	private const STATE_OK = 'ok';
	private const STATE_UNKNOWN = 'unknown';

	// Máximo de filas (grupos o patrones).
	private const MAX_ROWS = 50;

	protected function doAction(): void {
		$f = $this->fields_values;

		$output = [
			'name' => $this->getInput('name', $this->widget->getDefaultName()),
			'user' => [
				'debug_mode' => $this->getDebugMode()
			]
		];

		$hosts = $this->getHosts();
		$triggers = $hosts ? $this->getTriggers(array_keys($hosts)) : [];

		$rows = [];

		switch ((int) $f['rows']) {
			case Widget::ROWS_PATTERNS:
				foreach (array_slice($this->parsePatterns(), 0, self::MAX_ROWS) as [$label, $pattern]) {
					$rows[] = [
						'label' => $label,
						'triggers' => array_filter($triggers,
							static fn(array $t): bool => self::matches($t['description'], $pattern)
						),
						'url_filter' => self::problemNameFilter($pattern)
					];
				}
				break;

			case Widget::ROWS_GROUPS:
				$triggers = $this->filterByPatterns($triggers);
				$rows = $this->rowsByGroup($hosts, $triggers);
				break;

			case Widget::ROWS_SEVERITY:
				$triggers = $this->filterByPatterns($triggers);

				for ($severity = TRIGGER_SEVERITY_COUNT - 1; $severity >= (int) $f['min_severity']; $severity--) {
					$rows[] = [
						'label' => CSeverityHelper::getName($severity),
						'triggers' => array_filter($triggers,
							static fn(array $t): bool => (int) $t['priority'] === $severity
						),
						'url_filter' => ['severities' => [$severity]]
					];
				}
				break;

			default:
				$rows[] = [
					'label' => '',
					'triggers' => $this->filterByPatterns($triggers),
					'url_filter' => []
				];
		}

		$columns = [];

		foreach (Widget::COLUMNS as $column => $defaults) {
			if ((int) $f['show_'.$column] === 1) {
				$color = $f['color_'.$column];

				$columns[$column] = [
					'label' => $f['label_'.$column],
					'color' => $color,
					'text_color' => $color !== '' ? self::contrastColor($color) : ''
				];
			}
		}

		$table_rows = [];

		foreach ($rows as $row) {
			$counts = (int) $f['count_by'] === Widget::COUNT_TRIGGERS
				? $this->countTriggers($row['triggers'])
				: $this->countHosts($row['triggers']);

			$table_rows[] = [
				'label' => $row['label'],
				'counts' => $counts,
				'url' => $this->problemsUrl($row['url_filter'])
			];
		}

		$output['status'] = [
			'columns' => $columns,
			'rows' => $table_rows,
			'show_row_labels' => (int) $f['rows'] !== Widget::ROWS_TOTAL,
			'layout' => (int) $f['layout'],
			'dim_zero' => (int) $f['dim_zero'] === 1,
			'empty_text' => Widget::t('Sin filas: revisa grupos o patrones.', 'No rows: check groups or patterns.')
		];

		$this->setResponse(new CControllerResponseData($output));
	}

	/**
	 * Equipos monitoreados que pasan los filtros, con sus grupos.
	 */
	private function getHosts(): array {
		$f = $this->fields_values;
		$is_template = $this->isTemplateDashboard();

		if ($is_template && !$f['hostids']) {
			return [];
		}

		$options = [
			'output' => ['hostid', 'name'],
			'selectHostGroups' => ['groupid', 'name'],
			'monitored_hosts' => true,
			'preservekeys' => true
		];

		if (!$is_template && $f['groupids']) {
			$options['groupids'] = getSubGroups($f['groupids']);
		}

		if ($f['hostids']) {
			$options['hostids'] = $f['hostids'];
		}

		if (!$is_template && $f['host_tags']) {
			$options['evaltype'] = $f['evaltype_host'];
			$options['tags'] = $f['host_tags'];
		}

		if ((int) $f['maintenance'] !== 1) {
			$options['filter'] = ['maintenance_status' => HOST_MAINTENANCE_STATUS_OFF];
		}

		return API::Host()->get($options);
	}

	/**
	 * Triggers activos y monitoreados de esos equipos, desde la severidad mínima.
	 */
	private function getTriggers(array $hostids): array {
		return API::Trigger()->get([
			'output' => ['triggerid', 'description', 'value', 'state', 'priority'],
			'selectHosts' => ['hostid'],
			'hostids' => $hostids,
			'min_severity' => (int) $this->fields_values['min_severity'],
			'monitored' => true,
			'expandDescription' => true,
			'preservekeys' => true
		]);
	}

	/**
	 * Líneas del campo de patrones como [[etiqueta, patrón], ...]. "Ping=*ICMP*" da etiqueta Ping.
	 */
	private function parsePatterns(): array {
		$result = [];

		foreach (preg_split('/\r\n|\r|\n/', (string) $this->fields_values['patterns']) as $line) {
			$line = trim($line);

			if ($line === '') {
				continue;
			}

			$pos = mb_strpos($line, '=');

			if ($pos !== false && trim(mb_substr($line, $pos + 1)) !== '') {
				$label = trim(mb_substr($line, 0, $pos));
				$pattern = trim(mb_substr($line, $pos + 1));
				$result[] = [$label !== '' ? $label : $pattern, $pattern];
			}
			else {
				$result[] = [$line, $line];
			}
		}

		return $result;
	}

	/**
	 * En modo total, grupo o severidad, los patrones (si hay) filtran los triggers.
	 */
	private function filterByPatterns(array $triggers): array {
		$patterns = array_column($this->parsePatterns(), 1);

		if (!$patterns) {
			return $triggers;
		}

		return array_filter($triggers, static function (array $trigger) use ($patterns): bool {
			foreach ($patterns as $pattern) {
				if (self::matches($trigger['description'], $pattern)) {
					return true;
				}
			}

			return false;
		});
	}

	/**
	 * Patrón con * sin distinguir mayúsculas. Sin * se busca como "contiene", igual que en Zabbix.
	 */
	private static function matches(string $text, string $pattern): bool {
		if (strpos($pattern, '*') === false) {
			return mb_stripos($text, $pattern) !== false;
		}

		$regex = '/^'.str_replace('\*', '.*', preg_quote($pattern, '/')).'$/iu';

		return preg_match($regex, $text) === 1;
	}

	/**
	 * Para el enlace a Problemas: el filtro "Problema" de Zabbix no acepta *, así que solo se usa si el patrón
	 * es un solo texto rodeado (o no) de *.
	 */
	private static function problemNameFilter(string $pattern): array {
		$name = trim($pattern, '*');

		return ($name !== '' && strpos($name, '*') === false) ? ['name' => $name] : [];
	}

	/**
	 * Una fila por grupo: los grupos elegidos (con sus subgrupos) o, si no se eligió ninguno, todos los grupos
	 * de los equipos.
	 */
	private function rowsByGroup(array $hosts, array $triggers): array {
		$f = $this->fields_values;
		$groups = [];

		if (!$this->isTemplateDashboard() && $f['groupids']) {
			$selected = API::HostGroup()->get([
				'output' => ['groupid', 'name'],
				'groupids' => $f['groupids'],
				'preservekeys' => true
			]);

			foreach ($selected as $groupid => $group) {
				$groups[$groupid] = ['name' => $group['name'], 'groupids' => array_flip(getSubGroups([$groupid]))];
			}
		}
		else {
			foreach ($hosts as $host) {
				foreach ($host['hostgroups'] as $group) {
					$groups[$group['groupid']] = [
						'name' => $group['name'],
						'groupids' => [$group['groupid'] => true]
					];
				}
			}
		}

		CArrayHelper::sort($groups, ['name']);
		$groups = array_slice($groups, 0, self::MAX_ROWS, true);

		$rows = [];

		foreach ($groups as $groupid => $group) {
			$hostids = [];

			foreach ($hosts as $hostid => $host) {
				foreach ($host['hostgroups'] as $host_group) {
					if (array_key_exists($host_group['groupid'], $group['groupids'])) {
						$hostids[$hostid] = true;
						break;
					}
				}
			}

			$rows[] = [
				'label' => $group['name'],
				'triggers' => array_filter($triggers, static function (array $trigger) use ($hostids): bool {
					foreach ($trigger['hosts'] as $host) {
						if (array_key_exists($host['hostid'], $hostids)) {
							return true;
						}
					}

					return false;
				}),
				'url_filter' => ['groupids' => [$groupid]]
			];
		}

		return $rows;
	}

	private static function triggerState(array $trigger): string {
		if ((int) $trigger['state'] === TRIGGER_STATE_UNKNOWN) {
			return self::STATE_UNKNOWN;
		}

		return (int) $trigger['value'] === TRIGGER_VALUE_TRUE ? self::STATE_PROBLEM : self::STATE_OK;
	}

	private function countTriggers(array $triggers): array {
		$counts = ['problem' => 0, 'ok' => 0, 'unknown' => 0, 'total' => count($triggers)];

		foreach ($triggers as $trigger) {
			$counts[self::triggerState($trigger)]++;
		}

		return $counts;
	}

	/**
	 * Cada equipo cuenta una vez: en Problema si alguno de sus triggers está en problema; si no, en
	 * Desconocido si alguno está desconocido; si no, en OK.
	 */
	private function countHosts(array $triggers): array {
		$rank = [self::STATE_OK => 0, self::STATE_UNKNOWN => 1, self::STATE_PROBLEM => 2];
		$host_state = [];

		foreach ($triggers as $trigger) {
			$state = self::triggerState($trigger);

			foreach ($trigger['hosts'] as $host) {
				$current = $host_state[$host['hostid']] ?? null;

				if ($current === null || $rank[$state] > $rank[$current]) {
					$host_state[$host['hostid']] = $state;
				}
			}
		}

		$counts = ['problem' => 0, 'ok' => 0, 'unknown' => 0, 'total' => count($host_state)];

		foreach ($host_state as $state) {
			$counts[$state]++;
		}

		return $counts;
	}

	/**
	 * Enlace a Monitoring › Problems con los mismos grupos, equipos y severidades.
	 */
	private function problemsUrl(array $extra): string {
		$f = $this->fields_values;

		$url = (new CUrl('zabbix.php'))
			->setArgument('action', 'problem.view')
			->setArgument('filter_set', '1');

		$groupids = $extra['groupids'] ?? (!$this->isTemplateDashboard() ? $f['groupids'] : []);

		if ($groupids) {
			$url->setArgument('groupids', $groupids);
		}

		if ($f['hostids']) {
			$url->setArgument('hostids', $f['hostids']);
		}

		$url->setArgument('severities', $extra['severities']
			?? range((int) $f['min_severity'], TRIGGER_SEVERITY_COUNT - 1)
		);

		if (array_key_exists('name', $extra)) {
			$url->setArgument('name', $extra['name']);
		}

		return $url->getUrl();
	}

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
