# State timeline (state_timeline)

**English** | [Español](README.es.md)

Dashboard widget for **Zabbix 7.0** that draws one bar per item showing what happened during the period:
green = UP, red = DOWN, amber = other value, striped gray = no data. The **UP %** is shown on the right.

Useful to see at a glance the outages of WAN links, VPN tunnels, services or devices over the last hours or days.

![Preview, light theme](docs/vista-previa-claro.png)
![Preview, dark theme](docs/vista-previa-oscuro.png)

## Requirements

- Zabbix 7.0 (tested on 7.0.32 with MariaDB 10.11).
- Numeric or text items (for example `net.if.status`, `icmpping`, an `up`/`down` state).
- The period uses the item's **history**. If you pick 30 d and the item keeps 7 d of history, the older part shows as "no data".

## Installation

1. Copy the `state_timeline` folder to `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Select **State timeline** and click **Enable**.

## Settings

| Field | What it does |
|---|---|
| Items by | **Item list**: pick each item by hand. **Item patterns**: find items by name, like the Honeycomb widget. |
| Items *(item list)* | One or more items, one row each, in the order you pick them (50 max). With **Override host** it uses the items with the same keys on the selected host. |
| Host groups, Hosts, Host tags *(patterns)* | Optional filters for the hosts to search in. Subgroups are included. Empty = all monitored hosts. |
| Item patterns *(patterns)* | Item names to look for; `*` is a wildcard (`*ping*`, `Interface * status`). `*` alone = every item. Rows are sorted by host and item name; if more than 50 items match, the first 50 are shown with a note. |
| Item tags *(patterns)* | Optional filter by item tags. |
| Show hosts in maintenance *(patterns)* | Off by default: hosts in maintenance are left out. |
| Period | 1 h, 3 h, 6 h, 12 h, 1 d, 3 d, 7 d, 14 d or 30 d. |
| UP values | Comma-separated list. Matches the value and also its value map text. Numbers are compared as numbers (`1` = `1.0`). |
| DOWN values | Comma-separated list. Empty = anything that is not UP is DOWN. If you fill it, values in neither list show as "other value". |
| Row name | Item, Host: item, or Host. Clicking the name opens the item's history. |
| Show UP % | Time UP over the time with data (gaps don't count). |
| Show time axis | Hour marks (or day marks for long periods) below the bars. |
| No data gap (min) | If more than this passes between two values, that stretch is marked "no data". Set it above the item's update interval. |
| Bar height, colors | Appearance. |

Hovering a segment shows its state, value, start and end times and duration.

## License

MIT, see [LICENSE](../LICENSE).
