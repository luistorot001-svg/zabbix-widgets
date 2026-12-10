# Host tiles (host_tiles)

**English** | [Español](README.es.md)

Dashboard widget for **Zabbix 7.0** that works like the built-in Honeycomb widget, with two additions:

- **Shape**: hexagons, rounded hexagons, rectangles or rounded rectangles.
- **Long names fit the tile**: the name wraps onto several lines (breaking at spaces and after `- _ . / : @`)
  and its font shrinks until it fits inside the shape. If it still does not fit at the minimum size, the extra
  lines end with "…". You can also choose one line, cut with "…".

Each tile is one item found by pattern. The tile color follows the thresholds, and clicking a tile opens the
item's graph (or its values, for text items). Hover a tile to see host, item, value and time.

![Preview, light theme](docs/vista-previa-claro.png)
![Preview, dark theme](docs/vista-previa-oscuro.png)

This is an independent widget written from scratch. It does not change or replace the built-in Honeycomb.

## Requirements

- Zabbix 7.0 (tested on 7.0.32 with MariaDB 10.11).

## Installation

1. Copy the `host_tiles` folder to `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Select **Host tiles** and click **Enable**.

## Settings

| Field | What it does |
|---|---|
| Host groups, Hosts, Host tags | Which hosts to use. Groups include their subgroups. |
| Item patterns | Item names, `*` allowed (for example `*ICMP ping*` or `CPU*`). Required. |
| Item tags | Filter items by tag. |
| Show hosts in maintenance | Off by default, like Honeycomb. |
| Shape | Hexagons, Rounded hexagons, Rectangles or Rounded rectangles. Rectangles fill the whole widget and fit long names best. |
| Label | Host, Item, or Host: item. |
| Long names | **Fit to the shape** (wrap and shrink) or **One line (cut)**. |
| Show name / Show value | At least one must be on. |
| Decimals, Units | Number format. Empty units = the item's units (with K, M, G). Value mappings are applied. |
| Background color | Tile color below the first threshold. Empty = neutral theme color. |
| Thresholds | Value + color list for numeric items. Accepts suffixes (`10M`, `1G`). |

Up to 300 tiles, sorted by host and item name. Text on colored tiles switches between white and dark for
contrast. Tiles without data in the *Max history display period* are dimmed and show "No data".

## License

MIT, see [LICENSE](../LICENSE).
