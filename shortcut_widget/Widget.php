<?php declare(strict_types = 0);
/*
 * Widget "Acceso directo" para dashboards de Zabbix 7.0.
 */

namespace Modules\ShortcutWidget;

use CWebUser;
use Zabbix\Core\CWidget;

class Widget extends CWidget {

	// Disposición del icono respecto al texto.
	public const LAYOUT_VERTICAL = 0;
	public const LAYOUT_HORIZONTAL = 1;

	// Qué se muestra junto al texto.
	public const VISUAL_ICON = 0;
	public const VISUAL_ZABBIX_IMAGE = 1;
	public const VISUAL_URL_IMAGE = 2;
	public const VISUAL_NONE = 3;

	/**
	 * Iconos disponibles: número => [nombre en español, nombre en inglés, contenido SVG].
	 * Dibujos propios en una cuadrícula de 24×24, con trazo del color del texto (currentColor).
	 * El número es lo que se guarda en la base: no cambiar los existentes, solo agregar al final.
	 */
	public const ICONS = [
		1 => ['Enlace', 'Link', '<path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1.5 1.5"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1.5-1.5"/>'],
		2 => ['Enlace externo', 'External link', '<path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>'],
		3 => ['Dashboard', 'Dashboard', '<rect x="3" y="3" width="8" height="10" rx="1.5"/><rect x="13" y="3" width="8" height="6" rx="1.5"/><rect x="13" y="11" width="8" height="10" rx="1.5"/><rect x="3" y="15" width="8" height="6" rx="1.5"/>'],
		4 => ['Gráfica', 'Chart', '<path d="M3 3v18h18"/><path d="M7 15l4-5 3 3 5-7"/>'],
		5 => ['Mapa', 'Map', '<path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14"/><path d="M15 6v14"/>'],
		6 => ['Servidor', 'Server', '<rect x="3" y="4" width="18" height="7" rx="1.5"/><rect x="3" y="13" width="18" height="7" rx="1.5"/><path d="M7 7.5h.01M7 16.5h.01"/><path d="M11 7.5h6M11 16.5h6"/>'],
		7 => ['Red', 'Network', '<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="2" y="16" width="6" height="5" rx="1"/><rect x="16" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M5 16v-4h14v4"/>'],
		8 => ['Teléfono', 'Phone', '<path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>'],
		9 => ['WiFi', 'Wi-Fi', '<path d="M2 9a15 15 0 0 1 20 0"/><path d="M5 12.5a10 10 0 0 1 14 0"/><path d="M8.5 16a5 5 0 0 1 7 0"/><path d="M12 19.5h.01"/>'],
		10 => ['Nube', 'Cloud', '<path d="M7 18a4.5 4.5 0 0 1-.5-8.97A6 6 0 0 1 18 8.5a4.75 4.75 0 0 1-.5 9.5H7z"/>'],
		11 => ['Alerta', 'Alert', '<path d="M12 3L2 20h20L12 3z"/><path d="M12 10v4"/><path d="M12 17h.01"/>'],
		12 => ['Campana', 'Bell', '<path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4l2-2z"/><path d="M10 21h4"/>'],
		13 => ['Documento', 'Document', '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/>'],
		14 => ['Ajustes', 'Settings', '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>'],
		15 => ['Inicio', 'Home', '<path d="M3 11l9-8 9 8"/><path d="M5 9.5V20h5v-6h4v6h5V9.5"/>'],
		16 => ['Mundo', 'Globe', '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18a14 14 0 0 1 0-18z"/>'],
		17 => ['Cámara', 'Camera', '<rect x="3" y="6" width="12" height="12" rx="2"/><path d="M15 10l6-3v10l-6-3"/>'],
		18 => ['Usuarios', 'Users', '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14a6.5 6.5 0 0 1 3.5 6"/>'],
		19 => ['Soporte', 'Support', '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1"/><rect x="17" y="14" width="4" height="6" rx="1"/>'],
		20 => ['Estrella', 'Star', '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3l-5.5 2.9 1-6.2L3 9.6l6.2-.9L12 3z"/>']
	];

	public function getDefaultName(): string {
		return self::t('Acceso directo', 'Shortcut');
	}

	/**
	 * Lista para el selector del formulario, en el idioma del usuario.
	 */
	public static function getIconOptions(): array {
		$options = [];

		foreach (self::ICONS as $id => [$es, $en]) {
			$options[$id] = self::t($es, $en);
		}

		return $options;
	}

	/**
	 * Código SVG del icono, o null si no hay.
	 */
	public static function getIconSvg(int $id): ?string {
		if (!array_key_exists($id, self::ICONS)) {
			return null;
		}

		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"'.
			' stroke-linejoin="round" aria-hidden="true" focusable="false">'.self::ICONS[$id][2].'</svg>';
	}

	/**
	 * Texto según el idioma del usuario (User settings › Profile › Language):
	 * español si lo tiene en español, inglés con cualquier otro.
	 */
	public static function t(string $es, string $en): string {
		return CWebUser::getLang() === 'es' ? $es : $en;
	}
}
