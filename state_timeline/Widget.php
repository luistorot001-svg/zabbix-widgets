<?php declare(strict_types = 0);
/*
 * Widget "Línea de tiempo de estados" para dashboards de Zabbix 7.0.
 */

namespace Modules\StateTimeline;

use CWebUser;
use Zabbix\Core\CWidget;

class Widget extends CWidget {

	public const STATE_UP = 'up';
	public const STATE_DOWN = 'down';
	public const STATE_OTHER = 'other';
	public const STATE_NODATA = 'nodata';

	// De dónde salen los ítems.
	public const SOURCE_LIST = 0;
	public const SOURCE_PATTERNS = 1;

	// Texto de cada fila.
	public const LABEL_ITEM = 0;
	public const LABEL_HOST_ITEM = 1;
	public const LABEL_HOST = 2;

	// Periodos disponibles, en segundos.
	public const PERIODS = [3600, 10800, 21600, 43200, 86400, 259200, 604800, 1209600, 2592000];

	public function getDefaultName(): string {
		return self::t('Línea de tiempo de estados', 'State timeline');
	}

	public static function isSpanish(): bool {
		return CWebUser::getLang() === 'es';
	}

	public static function t(string $es, string $en): string {
		return self::isSpanish() ? $es : $en;
	}

	public static function periodLabel(int $seconds): string {
		return $seconds % 86400 === 0 ? ($seconds / 86400).' d' : ($seconds / 3600).' h';
	}

	/**
	 * Duración legible: "2 d 3 h", "1 h 5 min", "40 s".
	 */
	public static function duration(int $seconds): string {
		if ($seconds < 60) {
			return $seconds.' s';
		}

		$d = intdiv($seconds, 86400);
		$h = intdiv($seconds % 86400, 3600);
		$m = intdiv($seconds % 3600, 60);

		if ($d > 0) {
			return $d.' d'.($h > 0 ? ' '.$h.' h' : '');
		}

		return $h > 0 ? $h.' h'.($m > 0 ? ' '.$m.' min' : '') : $m.' min';
	}
}
