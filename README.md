# zabbix-widgets

**English** | [Español](README.es.md)

![Zabbix 7.0 LTS](https://img.shields.io/badge/Zabbix-7.0%20LTS-d40000)
![License: MIT](https://img.shields.io/badge/license-MIT-blue)
![Languages: EN / ES](https://img.shields.io/badge/UI-English%20%7C%20Espa%C3%B1ol-informational)

Frontend modules and dashboard widgets for **Zabbix 7.0 LTS**, free to use and adapt.

| Folder | Type | What it does |
|---|---|---|
| [`gs_panel`](gs_panel/) | Module (page) | **Monitoring › Phones** page with the status of Grandstream IP phones: availability, DND, SIP registration and problems. Includes the Zabbix template that feeds it |
| [`html_widget`](html_widget/) | Dashboard widget | Shows your own HTML content on a dashboard |
| [`header_widget`](header_widget/) | Dashboard widget | Header with title, subtitle and logo, no code needed |
| [`status_light`](status_light/) | Dashboard widget | UP/DOWN traffic light for any item: configurable colors, texts and size |
| [`kpi_card`](kpi_card/) | Dashboard widget | KPI card: big value with a sparkline for the period, % change and threshold colors |
| [`state_timeline`](state_timeline/) | Dashboard widget | State timeline: one UP / DOWN / no data bar per item for the period, with availability % |
| [`group_status`](group_status/) | Dashboard widget | Group status: one tile per host group or host, colored by its worst active problem, with counts and hosts OK |
| [`gauge_bar`](gauge_bar/) | Dashboard widget | Gauge and bar gauge: arc gauges or bars (gradient, basic, LCD) for one or more items, with threshold colors |
| [`host_tiles`](host_tiles/) | Dashboard widget | Host tiles: Honeycomb-style hexagons, rectangles or rounded tiles whose names wrap and shrink to fit |
| [`trigger_status`](trigger_status/) | Dashboard widget | Trigger status: Host availability-style table of hosts or triggers in Problem / OK / Unknown per pattern, group or severity, with editable columns and colors |
| [`shortcut_widget`](shortcut_widget/) | Dashboard widget | Shortcut card with an icon or logo and an optional link (another dashboard, a Zabbix page or a URL). Without a link it works as a logo |
| [`graphs_menu`](graphs_menu/) | Module (menu) | Adds **Monitoring › Graphs** below Hosts, to open graphs in one click |

Each folder has its own README (in English and Spanish) with requirements, installation and settings.

## Language

Every module follows each Zabbix user's language (**User settings › Profile › Language**): Spanish if
the user has Spanish, English for any other language. The module names in
**Administration › General › Modules** are in English, because Zabbix reads them from `manifest.json`
and they can't be translated.

## General installation

1. Copy the module folder to the frontend modules folder. In the official packages it is
   `/usr/share/zabbix/modules/`.
2. In Zabbix: **Administration › General › Modules › Scan directory**.
3. Select the module and click **Enable**.

The widgets then show up in the type list when you add a widget to a dashboard.

## Compatibility

Built for Zabbix 7.0 (`manifest_version` 2.0). They don't work on Zabbix 6.0. Other versions are not tested.

## License

MIT, see [LICENSE](LICENSE).
