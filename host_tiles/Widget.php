<?php declare(strict_types = 0);
/*
 * Widget "Mosaico de equipos" para dashboards de Zabbix 7.0.
 */

namespace Modules\HostTiles;

use CWebUser;
use Zabbix\Core\CWidget;

class Widget extends CWidget {

	// Figura de cada celda.
	public const SHAPE_HEXAGON = 0;
	public const SHAPE_RECTANGLE = 1;
	public const SHAPE_ROUNDED = 2;
	public const SHAPE_HEXAGON_ROUNDED = 3;

	// Cómo cabe el nombre.
	public const FIT_WRAP = 0;
	public const FIT_ONE_LINE = 1;

	// Qué nombre se muestra.
	public const LABEL_HOST = 0;
	public const LABEL_ITEM = 1;
	public const LABEL_HOST_ITEM = 2;


	public function getDefaultName(): string {
		return self::t('Mosaico de equipos', 'Host tiles');
	}

	public static function isSpanish(): bool {
		return CWebUser::getLang() === 'es';
	}

	public static function t(string $es, string $en): string {
		return self::isSpanish() ? $es : $en;
	}
}
