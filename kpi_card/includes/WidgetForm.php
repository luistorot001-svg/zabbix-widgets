<?php declare(strict_types = 0);

namespace Modules\KpiCard\Includes;

use API;
use Modules\KpiCard\Widget;
use Zabbix\Widgets\{
	CWidgetField,
	CWidgetForm
};
use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldCheckBoxList,
	CWidgetFieldColor,
	CWidgetFieldIntegerBox,
	CWidgetFieldMultiSelectItem,
	CWidgetFieldMultiSelectOverrideHost,
	CWidgetFieldRadioButtonList,
	CWidgetFieldSelect,
	CWidgetFieldTextBox,
	CWidgetFieldThresholds
};

class WidgetForm extends CWidgetForm {

	/**
	 * Si las unidades del ítem son binarias (B, Bps), los umbrales "1K" valen 1024 y no 1000.
	 */
	private bool $is_binary_units = false;

	public function __construct(array $values, ?string $templateid) {
		parent::__construct($values, $templateid);

		if (array_key_exists('units', $this->values) && $this->values['units'] !== '') {
			$this->is_binary_units = isBinaryUnits($this->values['units']);
		}
		elseif (array_key_exists('itemid', $this->values) && is_array($this->values['itemid'])
				&& !array_key_exists(CWidgetField::FOREIGN_REFERENCE_KEY, $this->values['itemid'])) {
			$items = API::Item()->get([
				'output' => ['units'],
				'itemids' => $this->values['itemid'],
				'webitems' => true
			]);

			$this->is_binary_units = $items && isBinaryUnits($items[0]['units']);
		}
	}

	/**
	 * Zabbix no guarda una lista de casillas vacía y al reabrir aplicaría el valor por defecto.
	 * El campo oculto "show_none" recuerda que el usuario desmarcó todo (solo el valor grande).
	 */
	protected function normalizeValues(array $values): array {
		if (array_key_exists('show', $values)) {
			$values['show_none'] = ($values['show'] === '' || $values['show'] === []) ? 1 : 0;
		}
		elseif (array_key_exists('show_none', $values) && (int) $values['show_none'] === 1) {
			$values['show'] = [];
		}

		return $values;
	}

	public function addFields(): self {
		$periods = [];

		foreach (Widget::PERIODS as $seconds) {
			$periods[$seconds] = Widget::periodLabel($seconds);
		}

		return $this
			->addField(
				(new CWidgetFieldMultiSelectItem('itemid', Widget::t('Ítem', 'Item')))
					->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK)
					->setMultiple(false)
			)
			->addField(
				new CWidgetFieldMultiSelectOverrideHost()
			)
			->addField(
				(new CWidgetFieldCheckBoxList('show', Widget::t('Mostrar', 'Show'), [
					Widget::SHOW_LABEL => Widget::t('Etiqueta', 'Label'),
					Widget::SHOW_SPARKLINE => Widget::t('Mini gráfica', 'Sparkline'),
					Widget::SHOW_CHANGE => Widget::t('Cambio en el periodo', 'Change in period'),
					Widget::SHOW_STATS => Widget::t('Mín / prom / máx', 'Min / avg / max'),
					Widget::SHOW_TIME => Widget::t('Hora del dato', 'Data time')
				]))->setDefault([Widget::SHOW_LABEL, Widget::SHOW_SPARKLINE, Widget::SHOW_CHANGE])
			)
			->addField(
				new CWidgetFieldCheckBox('show_none')
			)
			->addField(
				new CWidgetFieldTextBox('label',Widget::t('Etiqueta', 'Label'))
			)
			->addField(
				(new CWidgetFieldSelect('period', Widget::t('Periodo', 'Period'), $periods))->setDefault(86400)
			)
			->addField(
				(new CWidgetFieldRadioButtonList('spark_function', Widget::t('Puntos de la gráfica', 'Sparkline points'), [
					Widget::SPARK_AVG => Widget::t('Promedio', 'Average'),
					Widget::SPARK_MAX => Widget::t('Máximo', 'Maximum'),
					Widget::SPARK_MIN => Widget::t('Mínimo', 'Minimum')
				]))->setDefault(Widget::SPARK_AVG)
			)
			->addField(
				(new CWidgetFieldIntegerBox('decimals', Widget::t('Decimales', 'Decimals'), 0, 10))->setDefault(2)
			)
			->addField(
				new CWidgetFieldTextBox('units', Widget::t('Unidades', 'Units'))
			)
			->addField(
				(new CWidgetFieldIntegerBox('value_size', Widget::t('Tamaño del valor (%)', 'Value size (%)'), 5, 100))
					->setDefault(30)
			)
			->addField(
				(new CWidgetFieldCheckBox('units_small', Widget::t('Unidades más pequeñas', 'Smaller units')))
					->setDefault(1)
			)
			->addField(
				new CWidgetFieldColor('bg_color', Widget::t('Color de fondo', 'Background color'))
			)
			->addField(
				(new CWidgetFieldCheckBox('bg_gradient', Widget::t('Fondo con degradado', 'Gradient background')))
					->setDefault(1)
			)
			->addField(
				(new CWidgetFieldRadioButtonList('rise', Widget::t('Si el valor sube es', 'When the value rises it is'), [
					Widget::RISE_GOOD => Widget::t('Bueno', 'Good'),
					Widget::RISE_BAD => Widget::t('Malo', 'Bad'),
					Widget::RISE_NEUTRAL => Widget::t('Neutral', 'Neutral')
				]))->setDefault(Widget::RISE_GOOD)
			)
			->addField(
				(new CWidgetFieldColor('spark_color', Widget::t('Color de la gráfica', 'Sparkline color')))
					->setDefault('2E86DE')
			)
			->addField(
				(new CWidgetFieldCheckBox('spark_fill', Widget::t('Rellenar bajo la línea', 'Fill under the line')))
					->setDefault(1)
			)
			->addField(
				new CWidgetFieldThresholds('thresholds', Widget::t('Umbrales', 'Thresholds'), $this->is_binary_units)
			)
			->addField(
				(new CWidgetFieldRadioButtonList('color_target', Widget::t('Color del umbral en', 'Threshold color on'), [
					Widget::COLOR_VALUE => Widget::t('Valor', 'Value'),
					Widget::COLOR_BACKGROUND => Widget::t('Fondo', 'Background')
				]))->setDefault(Widget::COLOR_VALUE)
			)
			->addField(
				(new CWidgetFieldIntegerBox('nodata_minutes', Widget::t('Sin datos después de (min)', 'No data after (min)'), 0, 10080))->setDefault(0)
			);
	}
}
