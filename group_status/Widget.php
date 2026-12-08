<?php declare(strict_types = 0);
/*
 * Widget "Estado por grupo" para dashboards de Zabbix 7.0.
 */

namespace Modules\GroupStatus;

use CWebUser;
use Zabbix\Core\CWidget;

class Widget extends CWidget {

	// Una tarjeta por grupo o por equipo.
	public const BY_GROUP = 0;
	public const BY_HOST = 1;

	// Qué mostrar en cada tarjeta.
	public const SHOW_COUNTS = 0;
	public const SHOW_HOSTS = 1;

	// Orden de las tarjetas.
	public const SORT_NAME = 0;
	public const SORT_SEVERITY = 1;

	// Estilo de las tarjetas.
	public const STYLE_FILL = 0;
	public const STYLE_BORDER = 1;

	public function getDefaultName(): string {
		return self::t('Estado por grupo', 'Group status');
	}

	public static function isSpanish(): bool {
		return CWebUser::getLang() === 'es';
	}

	public static function t(string $es, string $en): string {
		return self::isSpanish() ? $es : $en;
	}
}
