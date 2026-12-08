<?php declare(strict_types = 0);

namespace Modules\GroupStatus\Includes;

use CSeverityHelper;
use Modules\GroupStatus\Widget;
use Zabbix\Widgets\CWidgetForm;
use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldCheckBoxList,
	CWidgetFieldColor,
	CWidgetFieldIntegerBox,
	CWidgetFieldMultiSelectGroup,
	CWidgetFieldMultiSelectHost,
	CWidgetFieldRadioButtonList,
	CWidgetFieldSelect,
	CWidgetFieldTags,
	CWidgetFieldTextBox
};

class WidgetForm extends CWidgetForm {

	/**
	 * Zabbix no guarda una lista de casillas vacía; "show_none" recuerda que el usuario desmarcó todo.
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
		$severities = [];

		foreach (range(TRIGGER_SEVERITY_NOT_CLASSIFIED, TRIGGER_SEVERITY_COUNT - 1) as $severity) {
			$severities[$severity] = CSeverityHelper::getName($severity);
		}

		return $this
			->addField(
				(new CWidgetFieldRadioButtonList('show_by', Widget::t('Una tarjeta por', 'One tile per'), [
					Widget::BY_GROUP => Widget::t('Grupo de equipos', 'Host group'),
					Widget::BY_HOST => Widget::t('Equipo', 'Host')
				]))->setDefault(Widget::BY_GROUP)
			)
			->addField(
				new CWidgetFieldMultiSelectGroup('groupids', Widget::t('Grupos de equipos', 'Host groups'))
			)
			->addField(
				new CWidgetFieldMultiSelectHost('hostids', Widget::t('Equipos', 'Hosts'))
			)
			->addField(
				(new CWidgetFieldRadioButtonList('evaltype_host', Widget::t('Etiquetas de equipo', 'Host tags'), [
					TAG_EVAL_TYPE_AND_OR => Widget::t('Y/O', 'And/Or'),
					TAG_EVAL_TYPE_OR => Widget::t('O', 'Or')
				]))->setDefault(TAG_EVAL_TYPE_AND_OR)
			)
			->addField(
				new CWidgetFieldTags('host_tags')
			)
			->addField(
				(new CWidgetFieldCheckBox('subgroups', Widget::t('Incluir subgrupos', 'Include subgroups')))
					->setDefault(1)
			)
			->addField(
				(new CWidgetFieldCheckBox('short_names', Widget::t('Nombre corto del grupo', 'Short group name')))
			)
			->addField(
				(new CWidgetFieldSelect('min_severity', Widget::t('Severidad mínima', 'Minimum severity'), $severities))
					->setDefault(TRIGGER_SEVERITY_NOT_CLASSIFIED)
			)
			->addField(
				(new CWidgetFieldCheckBox('include_ack', Widget::t('Contar problemas reconocidos',
					'Count acknowledged problems'
				)))->setDefault(1)
			)
			->addField(
				new CWidgetFieldCheckBox('include_suppressed', Widget::t('Contar problemas suprimidos',
					'Count suppressed problems'
				))
			)
			->addField(
				(new CWidgetFieldCheckBoxList('show', Widget::t('Mostrar', 'Show'), [
					Widget::SHOW_COUNTS => Widget::t('Problemas por severidad', 'Problems by severity'),
					Widget::SHOW_HOSTS => Widget::t('Equipos OK', 'Hosts OK')
				]))->setDefault([Widget::SHOW_COUNTS, Widget::SHOW_HOSTS])
			)
			->addField(
				new CWidgetFieldCheckBox('show_none')
			)
			->addField(
				(new CWidgetFieldRadioButtonList('sort_by', Widget::t('Ordenar por', 'Sort by'), [
					Widget::SORT_NAME => Widget::t('Nombre', 'Name'),
					Widget::SORT_SEVERITY => Widget::t('Gravedad', 'Severity')
				]))->setDefault(Widget::SORT_NAME)
			)
			->addField(
				(new CWidgetFieldRadioButtonList('style', Widget::t('Estilo', 'Style'), [
					Widget::STYLE_FILL => Widget::t('Fondo de color', 'Colored background'),
					Widget::STYLE_BORDER => Widget::t('Borde de color', 'Colored border')
				]))->setDefault(Widget::STYLE_FILL)
			)
			->addField(
				(new CWidgetFieldIntegerBox('tile_width', Widget::t('Ancho mínimo de tarjeta (px)', 'Minimum tile width (px)'), 80, 600))
					->setDefault(180)
			)
			->addField(
				(new CWidgetFieldTextBox('ok_text', Widget::t('Texto sin problemas', 'No problems text')))->setDefault('OK')
			)
			->addField(
				(new CWidgetFieldColor('ok_color', Widget::t('Color sin problemas', 'No problems color')))->setDefault('1E9E4A')
			)
			->addField(
				(new CWidgetFieldColor('empty_color', Widget::t('Color sin equipos', 'No hosts color')))->setDefault('7F8C8D')
			);
	}
}
