<?php declare(strict_types = 0);
/*
 * Datos del panel en JSON. Usa la API interna con los permisos del usuario que está viendo:
 * cada usuario solo recibe los hosts que puede ver. Solo lectura (get).
 */

namespace Modules\GsPanel\Actions;

use API;
use CController;
use CControllerResponseData;
use CControllerResponseFatal;
use CWebUser;

class PanelData extends CController {

	// Ajustes (cambiarlos aquí y subir la versión en manifest.json)
	private const TEMPLATE = 'Grandstream IP Phone by HTTP';
	private const GRUPO = '';  // nombre de grupo de hosts; vacío = todos los que el usuario puede ver

	protected function init() {
		$this->disableCsrfValidation();
	}

	protected function checkInput() {
		$ret = $this->validateInput([]);

		if (!$ret) {
			$this->setResponse(new CControllerResponseFatal());
		}

		return $ret;
	}

	protected function checkPermissions() {
		return $this->getUserType() >= USER_TYPE_ZABBIX_USER;
	}

	protected function doAction() {
		$out = ['ahora' => time(), 'hosts' => [], 'items' => [], 'trig' => [], 'sevs' => [], 'error' => ''];

		/*
		 * Solo se necesita el ID del template. No se usa template.get porque en Zabbix 7.0 un usuario
		 * que no es Super admin solo ve los templates de grupos de templates con permiso, y el panel
		 * quedaba vacío. El ID se lee directo de la tabla hosts (no expone datos del template); los
		 * teléfonos se siguen pidiendo con host.get, que aplica los permisos del usuario sobre los
		 * grupos de hosts.
		 */
		$template = DBfetch(DBselect(
			'SELECT h.hostid FROM hosts h'.
			' WHERE h.host='.zbx_dbstr(self::TEMPLATE).
				' AND h.status='.HOST_STATUS_TEMPLATE
		));

		if (!$template) {
			$out['error'] = self::es()
				? 'No existe el template "'.self::TEMPLATE.'".'
				: 'The template "'.self::TEMPLATE.'" does not exist.';
			return $this->responder($out);
		}

		/*
		 * 2.5.0: severidades que usan los triggers del template (y sus prototipos), para que el menú
		 * "Problemas desde" solo ofrezca esos niveles. Solo devuelve números de severidad.
		 */
		$sevs = DBselect(
			'SELECT DISTINCT t.priority FROM triggers t'.
			' JOIN functions f ON f.triggerid=t.triggerid'.
			' JOIN items i ON i.itemid=f.itemid'.
			' WHERE i.hostid='.zbx_dbstr($template['hostid'])
		);
		while ($row = DBfetch($sevs)) {
			$out['sevs'][] = (int) $row['priority'];
		}
		sort($out['sevs']);

		$host_params = [
			'output' => ['hostid', 'name', 'host', 'maintenance_status'],
			'selectHostGroups' => ['groupid', 'name'],
			'selectInterfaces' => ['ip', 'dns', 'useip', 'main', 'type'],
			'templateids' => [$template['hostid']],
			'monitored_hosts' => true
		];

		if (self::GRUPO !== '') {
			$groups = API::HostGroup()->get([
				'output' => ['groupid'],
				'filter' => ['name' => [self::GRUPO]]
			]);

			if (!$groups) {
				$out['error'] = self::es()
					? 'No existe el grupo "'.self::GRUPO.'" o tu usuario no lo ve.'
					: 'The host group "'.self::GRUPO.'" does not exist or your user cannot see it.';
				return $this->responder($out);
			}

			$host_params['groupids'] = [$groups[0]['groupid']];
		}

		$out['hosts'] = API::Host()->get($host_params);
		$hostids = array_column($out['hosts'], 'hostid');

		if ($hostids) {
			$out['items'] = API::Item()->get([
				'output' => ['hostid', 'key_', 'name', 'description', 'lastvalue', 'lastclock'],
				'hostids' => $hostids,
				'monitored' => true,
				'search' => ['key_' => ['icmpping', 'gs.']],
				'startSearch' => true,
				'searchByAny' => true
			]);

			$out['trig'] = API::Trigger()->get([
				'output' => ['triggerid', 'description', 'priority', 'lastchange'],
				'selectHosts' => ['hostid'],
				'hostids' => $hostids,
				'filter' => ['value' => TRIGGER_VALUE_TRUE],
				'monitored' => true,
				'skipDependent' => true,
				'expandDescription' => true
			]);
		}

		return $this->responder($out);
	}

	private static function es(): bool {
		return CWebUser::getLang() === 'es';
	}

	private function responder(array $out) {
		$this->setResponse(new CControllerResponseData(['main_block' => json_encode($out)]));
	}
}
