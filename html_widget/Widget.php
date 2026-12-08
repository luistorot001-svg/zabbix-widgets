<?php declare(strict_types = 0);
/*
 * Widget HTML para dashboards de Zabbix 7.0.
 */

namespace Modules\HtmlWidget;

use CWebUser;
use Zabbix\Core\CWidget;

class Widget extends CWidget {

	public function getDefaultName(): string {
		return 'HTML';
	}

	/**
	 * true si el usuario tiene Zabbix en español (Perfil de usuario › Idioma).
	 * CWebUser::getLang() devuelve "es", "en", "fr"..., ya resuelto si el perfil dice "System default".
	 */
	public static function isSpanish(): bool {
		return CWebUser::getLang() === 'es';
	}

	/**
	 * Texto según el idioma del usuario: español si lo tiene en español, inglés con cualquier otro.
	 */
	public static function t(string $es, string $en): string {
		return self::isSpanish() ? $es : $en;
	}
}
