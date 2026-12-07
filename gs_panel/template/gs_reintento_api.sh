#!/bin/bash
# gs_reintento_api.sh · Zabbix 7.0 · template "Grandstream IP Phone by HTTP" v1.8.5+
#
# Crea en Zabbix, por la API, lo necesario para que la consulta web de un teléfono
# (item gs.poll, cada 6 h) se repita cada hora mientras esté fallando:
#   1. Macro global {$GS.RETRY.TOKEN} (secreta) con el token de API que le des.
#   2. Script "Grandstream: Execute now de la consulta API" (tipo Webhook, uso en acciones).
#   3. Acción de trigger "Grandstream: reintentar consulta API": cuando aparece el problema
#      con la etiqueta gs_api=reintento, a la 1 h ejecuta el script y lo repite cada hora
#      hasta que la consulta vuelve a responder.
#
# Uso (en el servidor Zabbix, o en cualquier equipo que llegue a la API):
#   bash gs_reintento_api.sh
# Pide la URL de la API y el token (el token no se muestra ni se guarda en archivos).
# Si ya existen, los actualiza. Se puede correr de nuevo sin problema.
#
# Requisito: token de un usuario con permiso de escritura sobre los hosts de teléfonos
# (Users > API tokens > Create API token, sin fecha de expiración).

set -euo pipefail
command -v python3 >/dev/null || { echo "Falta python3"; exit 1; }

read -r -p "URL de la API [http://127.0.0.1/api_jsonrpc.php]: " URL
URL=${URL:-http://127.0.0.1/api_jsonrpc.php}
read -r -s -p "Token de API: " TOKEN; echo
[ -n "$TOKEN" ] || { echo "Token vacío"; exit 1; }

GS_URL="$URL" GS_TOKEN="$TOKEN" python3 -I - <<'PY'
import json, os, ssl, sys, urllib.request

URL = os.environ['GS_URL']; TOKEN = os.environ['GS_TOKEN']
CTX = ssl.create_default_context()

def api(method, params, auth=True):
    body = json.dumps({'jsonrpc': '2.0', 'method': method, 'params': params, 'id': 1}).encode()
    req = urllib.request.Request(URL, body, {'Content-Type': 'application/json-rpc'})
    if auth:
        req.add_header('Authorization', 'Bearer ' + TOKEN)
    with urllib.request.urlopen(req, timeout=20, context=CTX) as r:
        res = json.loads(r.read().decode())
    if 'error' in res:
        raise SystemExit('Error en %s: %s %s' % (method, res['error'].get('message'), res['error'].get('data')))
    return res['result']

try:
    ver = api('apiinfo.version', {}, auth=False)
except SystemExit:
    raise
except Exception as e:
    raise SystemExit('No se pudo abrir %s (%s). Revisa la URL (por ejemplo http://127.0.0.1/zabbix/api_jsonrpc.php).' % (URL, e))
print('API de Zabbix', ver)

# Prueba del token y de permisos: debe ver al menos un item gs.poll.
items = api('item.get', {'output': ['itemid'], 'filter': {'key_': 'gs.poll'}, 'templated': False, 'editable': True, 'limit': 1})
if not items:
    raise SystemExit('El token no ve ningún item gs.poll editable: ¿el template está enlazado y el usuario tiene permiso de escritura?')
print('Token OK')

# 1) Macro global secreta con el token
MACRO = '{$GS.RETRY.TOKEN}'
m = api('usermacro.get', {'output': ['globalmacroid'], 'globalmacro': True, 'filter': {'macro': MACRO}})
if m:
    api('usermacro.updateglobal', {'globalmacroid': m[0]['globalmacroid'], 'value': TOKEN, 'type': 1})
    print('Macro', MACRO, 'actualizada')
else:
    api('usermacro.createglobal', {'macro': MACRO, 'value': TOKEN, 'type': 1,
        'description': 'Token de API para el reintento de la consulta de teléfonos Grandstream (gs_reintento_api.sh).'})
    print('Macro', MACRO, 'creada')

# 2) Script Webhook (lo ejecuta el servidor Zabbix)
JS = r'''
var p = JSON.parse(value);
function call(method, params) {
  var r = new HttpRequest();
  r.addHeader('Content-Type: application/json-rpc');
  r.addHeader('Authorization: Bearer ' + p.token);
  var t = r.post(p.url, JSON.stringify({ jsonrpc: '2.0', method: method, params: params, id: 1 }));
  var j = JSON.parse(t);
  if (j.error) throw method + ': ' + j.error.message + ' ' + j.error.data;
  return j.result;
}
var q = { output: ['itemid'], filter: { key_: 'gs.poll' } };
if (/^\d+$/.test(String(p.hostid))) q.hostids = [p.hostid]; else q.host = p.host;
var it = call('item.get', q);
if (!it.length) throw 'El host ' + p.host + ' no tiene el item gs.poll';
call('task.create', [{ type: 6, request: { itemid: it[0].itemid } }]);
return 'Execute now pedido para ' + p.host;
'''
SNAME = 'Grandstream: Execute now de la consulta API'
script = {
    'name': SNAME, 'type': 5, 'scope': 1, 'command': JS.strip(), 'timeout': '30s',
    'description': 'Pide "Execute now" del item gs.poll del host del problema. Lo usa la acción "Grandstream: reintentar consulta API".',
    'parameters': [
        {'name': 'url', 'value': URL},
        {'name': 'token', 'value': MACRO},
        {'name': 'hostid', 'value': '{HOST.ID}'},
        {'name': 'host', 'value': '{HOST.HOST}'},
    ],
}
s = api('script.get', {'output': ['scriptid'], 'filter': {'name': SNAME}})
if s:
    script['scriptid'] = s[0]['scriptid']
    api('script.update', script)
    scriptid = s[0]['scriptid']
    print('Script actualizado')
else:
    scriptid = api('script.create', script)['scriptids'][0]
    print('Script creado')

# 3) Acción de trigger
ANAME = 'Grandstream: reintentar consulta API'
action = {
    'name': ANAME, 'esc_period': '1h', 'status': 0,
    'filter': {'evaltype': 0, 'conditions': [
        {'conditiontype': 26, 'operator': 0, 'value2': 'gs_api', 'value': 'reintento'}]},
    'operations': [{
        'operationtype': 1, 'esc_step_from': 2, 'esc_step_to': 0,
        'opcommand': {'scriptid': scriptid}, 'opcommand_hst': [{'hostid': 0}]}],
}
a = api('action.get', {'output': ['actionid'], 'filter': {'name': ANAME}})
if a:
    action['actionid'] = a[0]['actionid']
    api('action.update', action)
    print('Acción actualizada')
else:
    action['eventsource'] = 0
    api('action.create', action)
    print('Acción creada')

print('Listo. Desde el próximo fallo, la consulta se repite cada hora hasta que el teléfono responda.')
PY
