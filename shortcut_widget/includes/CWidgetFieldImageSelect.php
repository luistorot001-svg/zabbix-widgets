<?php declare(strict_types = 0);

namespace Modules\ShortcutWidget\Includes;

use Zabbix\Widgets\CWidgetField;
use Zabbix\Widgets\Fields\CWidgetFieldSelect;

/**
 * Selector de imágenes de Administration › General › Images.
 *
 * Igual que el selector normal, con dos diferencias:
 * - guarda el ID como texto, porque los ID de Zabbix pueden ser más grandes que un entero de 32 bits;
 * - no rechaza un ID que ya no está en la lista (imagen borrada): la vista muestra un aviso en lugar
 *   de romper el widget.
 */
class CWidgetFieldImageSelect extends CWidgetFieldSelect {

	public function __construct(string $name, string $label, array $values) {
		parent::__construct($name, $label, $values);

		$this
			->setSaveType(ZBX_WIDGET_FIELD_TYPE_STR)
			->setDefault('0');
	}

	protected function getValidationRules(bool $strict = false): array {
		// Reglas de CWidgetField (texto), sin la lista cerrada 'in' de CWidgetFieldSelect.
		return CWidgetField::getValidationRules($strict);
	}
}
