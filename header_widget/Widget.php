<?php declare(strict_types = 0);
/*
 * Widget de cabecera para dashboards de Zabbix 7.0.
 */

namespace Modules\HeaderWidget;

use CWebUser;
use Zabbix\Core\CWidget;

class Widget extends CWidget {

	public const ALIGN_LEFT = 0;
	public const ALIGN_CENTER = 1;
	public const ALIGN_RIGHT = 2;

	public function getDefaultName(): string {
		return self::t('Cabecera', 'Header');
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
