<?php declare(strict_types = 0);
/*
 * Widget "Estado de triggers" para dashboards de Zabbix 7.0.
 */

namespace Modules\TriggerStatus;

use CWebUser;
use Zabbix\Core\CWidget;

class Widget extends CWidget {

	// Qué es cada fila.
	public const ROWS_TOTAL = 0;
	public const ROWS_PATTERNS = 1;
	public const ROWS_GROUPS = 2;
	public const ROWS_SEVERITY = 3;

	// Qué se cuenta.
	public const COUNT_HOSTS = 0;
	public const COUNT_TRIGGERS = 1;

	// Orientación de la tabla.
	public const LAYOUT_HORIZONTAL = 0;
	public const LAYOUT_VERTICAL = 1;

	// Columnas: clave => [texto ES, texto EN, color por defecto].
	public const COLUMNS = [
		'problem' => ['Problema', 'Problem', 'D32F2F'],
		'ok' => ['OK', 'OK', '1E9E4A'],
		'unknown' => ['Desconocido', 'Unknown', '7F8C8D'],
		'total' => ['Total', 'Total', '']
	];

	public function getDefaultName(): string {
		return self::t('Estado de triggers', 'Trigger status');
	}

	public static function isSpanish(): bool {
		return CWebUser::getLang() === 'es';
	}

	public static function t(string $es, string $en): string {
		return self::isSpanish() ? $es : $en;
	}
}
