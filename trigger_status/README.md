# Trigger status (trigger_status)

**English** | [Español](README.es.md)

Dashboard widget for **Zabbix 7.0** that looks like the built-in *Host availability* widget, but its counts come
from **triggers**: how many hosts (or triggers) are in **Problem**, **OK** or **Unknown**. Each column can be
shown or hidden, renamed and recolored.

![Preview, light theme](docs/vista-previa-claro.png)
![Preview, dark theme](docs/vista-previa-oscuro.png)

## Requirements

- Zabbix 7.0 (tested on 7.0.32 with MariaDB 10.11).

## Installation

1. Copy the `trigger_status` folder to `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Select **Trigger status** and click **Enable**.

## Settings

| Field | What it does |
|---|---|
| Host groups, Hosts, Host tags | Which hosts to use. Groups include their subgroups. |
| Include hosts in maintenance | Off by default. |
| Rows | **Total** (one row), **By pattern** (one row per line of *Trigger patterns*), **By group** (one row per selected group, or per group of the hosts if none is selected) or **By severity**. |
| Trigger patterns | One per line, `*` allowed; without `*` it means "contains". Name a row with `Name=pattern`, for example `Ping=*ICMP*`. With *By pattern* each line is a row; with the other options the lines filter the triggers (empty = all). |
| Minimum severity | Triggers below it are ignored. |
| Count | **Hosts**: each host counts once, in Problem if any of its triggers is in problem, else Unknown if any is unknown, else OK. **Triggers**: each trigger counts once. |
| Layout | Horizontal (states as columns) or Vertical (states as rows). |
| Dim cells with zero | Zero counts are shown faded. |
| Columns and colors | For Problem, OK, Unknown and Total: show or hide, text and color. Empty color = neutral theme color. Text on colored cells switches between white and dark for contrast. |

Only enabled triggers of monitored hosts and items are counted. Unknown means the trigger state is
*unknown* (for example, its item is not supported). Clicking a cell opens *Monitoring › Problems* filtered by the
same groups, hosts and severities (and by name, when the pattern is a plain text).

## License

MIT, see [LICENSE](../LICENSE).
