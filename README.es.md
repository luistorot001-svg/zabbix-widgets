# zabbix-widgets

[English](README.md) | **Español**

Módulos y widgets de frontend para **Zabbix 7.0 LTS**, libres para usar y adaptar.

| Carpeta | Tipo | Qué hace |
|---|---|---|
| [`gs_panel`](gs_panel/README.es.md) | Módulo (página) | Página **Monitoring › Teléfonos** con el estado de teléfonos IP Grandstream: disponible, DND, registro SIP y problemas. Incluye el template de Zabbix que lo alimenta |
| [`html_widget`](html_widget/README.es.md) | Widget de dashboard | Muestra contenido HTML propio dentro de un dashboard |
| [`header_widget`](header_widget/README.es.md) | Widget de dashboard | Cabecera con título, subtítulo y logotipo, sin escribir código |
| [`status_light`](status_light/README.es.md) | Widget de dashboard | Semáforo UP/DOWN para cualquier ítem: colores, textos y tamaño configurables |
| [`kpi_card`](kpi_card/README.es.md) | Widget de dashboard | Tarjeta KPI: valor grande con mini gráfica del periodo, cambio en % y colores por umbral |
| [`state_timeline`](state_timeline/README.es.md) | Widget de dashboard | Línea de tiempo de estados: barra UP/DOWN/sin datos por ítem en el periodo, con % de disponibilidad |
| [`group_status`](group_status/README.es.md) | Widget de dashboard | Estado por grupo: una tarjeta por grupo o equipo, del color de su problema más grave, con conteos y equipos OK |
| [`gauge_bar`](gauge_bar/README.es.md) | Widget de dashboard | Indicador y barras: arcos o barras (degradado, básico, LCD) para uno o varios ítems, con colores por umbral |
| [`host_tiles`](host_tiles/README.es.md) | Widget de dashboard | Mosaico de equipos: hexágonos, rectángulos o redondeados como Honeycomb, con nombres que se ajustan a la figura |
| [`trigger_status`](trigger_status/README.es.md) | Widget de dashboard | Estado de triggers: tabla tipo Host availability con equipos o triggers en Problema / OK / Desconocido por patrón, grupo o severidad, con columnas y colores editables |
| [`shortcut_widget`](shortcut_widget/README.es.md) | Widget de dashboard | Acceso directo con icono o logo y enlace opcional (otro dashboard, una página de Zabbix o una URL). Sin enlace sirve para poner un logo |
| [`graphs_menu`](graphs_menu/README.es.md) | Módulo (menú) | Agrega **Monitoring › Graphs** debajo de Hosts, para abrir las gráficas a un clic |

Cada carpeta tiene su propio README (en inglés y en español) con requisitos, instalación y ajustes.

## Idioma

Todos los módulos siguen el idioma de cada usuario de Zabbix (**User settings › Profile › Language**):
en español si lo tiene en español y en inglés con cualquier otro idioma. El nombre de cada módulo en
**Administration › General › Modules** está en inglés, porque Zabbix lo toma del `manifest.json` y no se puede traducir.

## Instalación general

1. Copia la carpeta del módulo a la carpeta de módulos del frontend. En los paquetes oficiales es
   `/usr/share/zabbix/modules/`.
2. En Zabbix: **Administration › General › Modules › Scan directory**.
3. Marca el módulo y pulsa **Enable**.

Los widgets aparecen después en la lista de tipos al agregar un widget a un dashboard.

## Compatibilidad

Hechos para Zabbix 7.0 (`manifest_version` 2.0). No funcionan en Zabbix 6.0. Otras versiones no están probadas.

## Licencia

MIT, ver [LICENSE](LICENSE).
