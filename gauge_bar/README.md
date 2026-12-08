# Gauge and bar gauge (gauge_bar)

**English** | [Español](README.es.md)

Dashboard widget for **Zabbix 7.0** that shows the last value of one or more numeric items as:

- **Gauge**: an arc per item, with an outer ring showing the threshold ranges.
- **Horizontal bars** or **vertical bars**, in three styles: **gradient** (colors of the scale), **basic** (solid
  color of the current value) or **LCD** (lit cells over the dimmed scale).

The value and the fill take the color of the highest threshold reached. Clicking an item opens its graph.

![Preview, dark theme](docs/vista-previa-oscuro.png)
![Preview, light theme](docs/vista-previa-claro.png)

## Requirements

- Zabbix 7.0 (tested on 7.0.32 with MariaDB 10.11).
- Numeric items (float or unsigned).

## Installation

1. Copy the `gauge_bar` folder to `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Select **Gauge and bar gauge** and click **Enable**.

## Settings

| Field | What it does |
|---|---|
| Items by | **Item list** (pick each item, with Override host) or **Item patterns** (host groups with subgroups, hosts, host tags, name patterns with `*`, item tags, hosts in maintenance), like the Honeycomb widget. Up to 50 items, sorted by host and name in pattern mode. |
| Display | Gauge, Horizontal bars or Vertical bars. |
| Bar style | Gradient, Basic or LCD (bars only). |
| Min, Max | Scale. Empty max = the highest current value. |
| Name | Item, Host: item, or Host. |
| Decimals, Units | Number format. Empty units = the item's units (with K, M, G). |
| Base color | Color below the first threshold. |
| Thresholds | Value + color list. Accepts suffixes (`10M`, `1G`). Thresholds use the units of the first item to read `K`/`Ki`. |
| Show threshold markers | Thin colored ring (gauge) or line (horizontal bars) showing the threshold ranges. |

## License

MIT, see [LICENSE](../LICENSE).
