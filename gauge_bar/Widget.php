<?php declare(strict_types = 0);
/*
 * Widget "Indicador y barras" para dashboards de Zabbix 7.0.
 */

namespace Modules\GaugeBar;

use CWebUser;
use Zabbix\Core\CWidget;

class Widget extends CWidget {

	// De dónde salen los ítems.
	public const SOURCE_LIST = 0;
	public const SOURCE_PATTERNS = 1;

	// Forma de dibujar.
	public const DISPLAY_GAUGE = 0;
	public const DISPLAY_BAR_H = 1;
	public const DISPLAY_BAR_V = 2;

	// Estilo de las barras.
	public const BAR_GRADIENT = 0;
	public const BAR_BASIC = 1;
	public const BAR_LCD = 2;

	// Texto de cada ítem.
	public const LABEL_ITEM = 0;
	public const LABEL_HOST_ITEM = 1;
	public const LABEL_HOST = 2;

	public function getDefaultName(): string {
		return self::t('Indicador y barras', 'Gauge and bar gauge');
	}

	public static function isSpanish(): bool {
		return CWebUser::getLang() === 'es';
	}

	public static function t(string $es, string $en): string {
		return self::isSpanish() ? $es : $en;
	}
}
