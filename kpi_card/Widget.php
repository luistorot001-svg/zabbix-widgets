<?php declare(strict_types = 0);
/*
 * Widget "Tarjeta KPI" para dashboards de Zabbix 7.0.
 */

namespace Modules\KpiCard;

use CWebUser;
use Zabbix\Core\CWidget;

class Widget extends CWidget {

	// Qué mostrar en la tarjeta.
	public const SHOW_LABEL = 0;
	public const SHOW_SPARKLINE = 1;
	public const SHOW_CHANGE = 2;
	public const SHOW_STATS = 3;
	public const SHOW_TIME = 4;

	// Cómo se interpreta una subida del valor (color de la flecha de cambio).
	public const RISE_GOOD = 0;
	public const RISE_BAD = 1;
	public const RISE_NEUTRAL = 2;

	// Dónde se aplica el color del umbral.
	public const COLOR_VALUE = 0;
	public const COLOR_BACKGROUND = 1;

	// Función para agrupar los puntos de la mini gráfica.
	public const SPARK_AVG = 0;
	public const SPARK_MAX = 1;
	public const SPARK_MIN = 2;

	// Periodos de la mini gráfica, en segundos.
	public const PERIODS = [3600, 10800, 21600, 43200, 86400, 604800, 2592000];

	public function getDefaultName(): string {
		return self::t('Tarjeta KPI', 'KPI card');
	}

	/**
	 * true si el usuario tiene Zabbix en español (Perfil de usuario › Idioma).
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

	/**
	 * Nombre corto del periodo: "24 h", "7 d"...
	 */
	public static function periodLabel(int $seconds): string {
		return $seconds % 86400 === 0 ? ($seconds / 86400).' d' : ($seconds / 3600).' h';
	}
}
