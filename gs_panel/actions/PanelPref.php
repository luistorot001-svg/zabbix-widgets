<?php declare(strict_types = 0);
/*
 * Guarda en el perfil de Zabbix del usuario lo último que eligió en el panel (2.3.0):
 * el grupo de hosts y la severidad mínima de los problemas. Así se conserva al volver a la página,
 * en cualquier navegador o equipo. Solo escribe en la tabla de perfiles del propio usuario
 * (la misma que usa Zabbix para recordar filtros) y pide el token CSRF de la página.
 */

namespace Modules\GsPanel\Actions;

use CController;
use CControllerResponseData;
use CControllerResponseFatal;
use CProfile;

class PanelPref extends CController {

	public const IDX_GRUPO = 'web.gs_panel.grupo';
	public const IDX_SEV = 'web.gs_panel.sev';

	protected function checkInput() {
		$ret = $this->validateInput([
			'grupo' => 'string',
			'sev' => 'in 0,1,2,3,4,5'
		]);

		if (!$ret) {
			$this->setResponse(new CControllerResponseFatal());
		}

		return $ret;
	}

	protected function checkPermissions() {
		return $this->getUserType() >= USER_TYPE_ZABBIX_USER;
	}

	protected function doAction() {
		DBstart();

		if ($this->hasInput('grupo')) {
			$grupo = mb_substr($this->getInput('grupo'), 0, 255);

			if ($grupo === '') {
				CProfile::delete(self::IDX_GRUPO);
			}
			else {
				CProfile::update(self::IDX_GRUPO, $grupo, PROFILE_TYPE_STR);
			}
		}

		if ($this->hasInput('sev')) {
			$sev = (int) $this->getInput('sev');

			if ($sev == 0) {
				CProfile::delete(self::IDX_SEV);
			}
			else {
				CProfile::update(self::IDX_SEV, $sev, PROFILE_TYPE_INT);
			}
		}

		CProfile::flush();
		$ok = DBend();

		$this->setResponse(new CControllerResponseData(['main_block' => json_encode(['ok' => (bool) $ok])]));
	}
}
