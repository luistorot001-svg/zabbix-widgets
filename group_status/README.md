# Group status (group_status)

**English** | [Español](README.es.md)

Dashboard widget for **Zabbix 7.0** that shows **one tile per host group (or per host)**, colored by its worst
active problem, using the severity colors configured in Zabbix. Green when there are no problems.

Each tile can show the problem count by severity and how many hosts are OK (for example "1 of 3 hosts OK").
Clicking a tile opens **Monitoring › Problems** filtered by that group or host.

Useful as a NOC view per customer, site or device type.

![Preview, light theme](docs/vista-previa-claro.png)
![Preview, dark theme](docs/vista-previa-oscuro.png)

## Requirements

- Zabbix 7.0 (tested on 7.0.32 with MariaDB 10.11).

## Installation

1. Copy the `group_status` folder to `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Select **Group status** and click **Enable**.

## Settings

| Field | What it does |
|---|---|
| One tile per | **Host group** or **Host**. |
| Host groups | Groups to show (one tile each). Empty = one tile for every group that has a matching host. In Host mode, it filters which hosts get a tile. |
| Hosts, Host tags | Optional filters for the hosts counted. Only monitored hosts are counted. |
| Include subgroups | A group's tile also counts the hosts of its subgroups (e.g. `Customers` includes `Customers/ACME`). |
| Short group name | Shows only the last part of the name (`Customers/ACME` → `ACME`). |
| Minimum severity | Problems below this severity are ignored. |
| Count acknowledged / suppressed problems | Whether acknowledged problems, or problems suppressed by maintenance, color the tile. |
| Show | Problems by severity, and Hosts OK. |
| Sort by | Name, or Severity (worst first, then by name). |
| Style | **Colored background** (white text with a soft gradient) or **Colored border** (theme background with a colored stripe). |
| Minimum tile width | Tiles fill the widget; the number of columns depends on this width. |
| No problems text / color, No hosts color | Text and colors for tiles without problems, or without hosts. |

Up to 100 tiles are shown. Symptom problems (cause/symptom correlation) are not counted, only causes.

## License

MIT, see [LICENSE](../LICENSE).
