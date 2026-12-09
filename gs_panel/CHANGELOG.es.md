# Cambios

[English](CHANGELOG.md) | **Español**

## 2.5.0
- El menú **Problemas desde** solo muestra las severidades que usan los triggers del template (y sus prototipos), además de Todas. Si la severidad guardada ya no se usa, se elige la siguiente más alta, que filtra igual.

## 2.4.2
- Vista Cuadrícula: se quitó la leyenda de colores arriba de los cuadros. Repetía las tarjetas de resumen de arriba y parecía otro juego de filtros.

## 2.4.1
- El nombre y la descripción del módulo en el `manifest.json` pasan a inglés
  (**Grandstream phone panel**). Es lo que se ve en *Administration › General › Modules*; el panel
  sigue el idioma de cada usuario como antes.
- README y CHANGELOG en inglés (`README.md`, `CHANGELOG.md`) y en español (`README.es.md`, `CHANGELOG.es.md`).

## 2.4.0
- Clic en el título de una columna de la lista (Extensión, Teléfono, Modelo, Disponible, DND,
  Registrado o la columna variable) para ordenar por ella de menor a mayor o de la A a la Z; otro
  clic invierte el orden. Una flecha junto al título indica la columna y el sentido. Los teléfonos
  sin dato en esa columna van siempre al final. En la columna variable, Problemas se ordena por
  severidad, y Latencia y Pérdida por su valor numérico. Cada navegador recuerda el orden elegido.
  Mientras no se elige una columna se usa el orden de siempre (primero los que tienen fallas).

## 2.3.1
- Corrige que un usuario que no es Super admin veía "Tu usuario no ve el template..." y 0
  teléfonos aunque tuviera permiso sobre los grupos de hosts de los teléfonos. En Zabbix 7.0
  `template.get` solo devuelve templates de grupos de templates con permiso, así que el panel ya
  no lo usa: lee solo el ID del template y pide los teléfonos con `host.get`, que sigue aplicando
  los permisos del usuario. Ya no hace falta dar permiso sobre grupos de templates.

## 2.3.0
- Nuevo selector **Problemas desde** junto al grupo: elige la severidad mínima de los problemas que
  se muestran (Todas, Información, Aviso, Media, Alta, Desastre). Los problemas por debajo no
  cuentan en la tarjeta "Con problemas", en los colores de la cuadrícula, en la columna Problemas
  ni en el detalle.
- El grupo y la severidad elegidos se guardan en el perfil de Zabbix del usuario (nueva acción
  `gs.panel.pref`, con token CSRF), así que se conservan al volver a la página, en cualquier
  navegador o equipo.
- Corrige que el grupo elegido volvía a "Todos" al abrir la página: el primer pintado, antes de
  tener datos, borraba el grupo guardado.

## 2.2.0
- El panel sigue el idioma de cada usuario de Zabbix: en español si lo tiene en español y en
  inglés con cualquier otro idioma. Aplica al menú (Teléfonos / Phones), al título de la página,
  a todos los textos y fechas del panel y a los mensajes de error. El idioma se lee de
  `CWebUser::getLang()` en PHP y del atributo `lang` de `<html>` en el navegador, que Zabbix 7.0
  llena con ese mismo valor. Los nombres de severidad en inglés son los de Zabbix (Not classified,
  Information, Warning, Average, High, Disaster).
- Los nombres de hosts, cuentas, grupos y problemas se muestran tal como están en Zabbix.
- Se quita "Encendido" de la columna variable y del detalle. El dato venía de `gs.snmp.uptime`,
  que es el tiempo desde que arrancó el agente SNMP, no el teléfono. En GRP2613 y GXV34xx ese
  agente se reinicia solo, y un teléfono con días encendido aparecía con minutos. El ítem se
  sigue usando solo para la hora de la última lectura.

## 2.1.0
- Colores según el tema de cada usuario: Blue, Dark, High-contrast light y High-contrast dark.
  Se leen del atributo `theme` que Zabbix 7.0 pone en la etiqueta `<html>`, y los colores base
  (fondo, superficie, líneas y texto) son los de cada tema de Zabbix. En alto contraste, las
  píldoras llevan borde para no depender solo del color.
- Tarjetas de resumen arriba: Teléfonos, Disponibles, Sin respuesta, Sin registro, Con DND,
  Con problemas y En mantenimiento (solo si hay). Al hacer clic filtran la lista y la cuadrícula;
  otro clic quita el filtro. "Teléfonos" limpia todos los filtros.
- Vista **Cuadrícula**: una casilla por teléfono con su extensión y un color (verde, ámbar,
  rojo o gris), ordenada por extensión. Al pasar el ratón muestra nombre y estado; al hacer clic
  abre ese teléfono en la lista. Cada navegador recuerda la vista elegida.
- La extensión ahora es su propia columna, con caja de búsqueda. "Teléfono" busca por nombre del
  host (o su IP, si el host se llama así) y nombre de la cuenta.
- Se quitó la columna IP. Ahora es una opción de la columna variable, con búsqueda por inicio
  (por ejemplo `172.17.69.`).
- Incluye 2.0.1: si el teléfono no da modelo o MAC por SNMP (GXV34xx), se usan los ítems
  `gs.web.model` y `gs.web.mac` del template.

## 2.0.0
- Adaptado a Zabbix 7.0: `manifest_version` 2.0, `Zabbix\Core\CModule`, página con `CHtmlPage`
  y `disableCsrfValidation()` (reemplaza a `disableSIDValidation()`, que ya no existe en 7.0).
- La consulta de hosts usa `selectHostGroups` (`selectGroups` está obsoleto en 7.0).
- Se incluye el template `Grandstream IP Phone by HTTP` v1.7.2 en `template/`.
- Primera versión pública.

## 1.2.0 (Zabbix 6.0)
- Columna final variable: Problemas, Latencia, Pérdida, Encendido, Firmware, Servidor SIP,
  Extensiones, MAC, N.º de parte o API web. Cada navegador recuerda la elección.
- Filtro por grupo de hosts (solo aparece si el usuario ve más de un grupo).

## 1.1.0 (Zabbix 6.0)
- Etiqueta bajo el nombre solo cuando algo no es normal: en mantenimiento, última lectura vieja o sin lecturas.
- Menú "Actualizar cada": 30 s, 1, 3, 5 y 10 min.
- Columnas Modelo (filtro por menú) e IP (filtro por inicio).

## 1.0.0 (Zabbix 6.0)
- Primera versión: página Monitoring > Teléfonos con estado por teléfono, filtros y detalle.
