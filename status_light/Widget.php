<?php declare(strict_types = 0);
/*
 * Widget "Semáforo UP/DOWN" para dashboards de Zabbix 7.0.
 */

namespace Modules\StatusLight;

use CWebUser;
use Zabbix\Core\CWidget;

class Widget extends CWidget {

	// Estados posibles del semáforo.
	public const STATE_UP = 'up';
	public const STATE_DOWN = 'down';
	public const STATE_UNKNOWN = 'unknown';

	// Estilo de dibujo.
	// Máximo de "Sin datos después de (min)": 365 días.
	public const NODATA_MAX = 525600;

	public const STYLE_FILL = 0;
	public const STYLE_CIRCLE = 1;

	// Qué mostrar dentro del indicador.
	public const SHOW_STATE = 0;
	public const SHOW_VALUE = 1;
	public const SHOW_TIME = 2;

	public function getDefaultName(): string {
		return self::t('Semáforo UP/DOWN', 'Status light UP/DOWN');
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
