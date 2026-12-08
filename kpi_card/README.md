# KPI card (kpi_card)

**English** | [Español](README.es.md)

Dashboard widget for **Zabbix 7.0** that shows a numeric item's value in large type, with:

- A **sparkline** for the chosen period, across the full width of the card.
- **Change in period** in %, with a green or red arrow depending on whether rising is good or bad.
- **Min / avg / max** for the period (optional).
- Color **thresholds** that paint the number or the whole card background.
- Clicking the card opens the item's graph.

![Preview, light theme](docs/vista-previa-claro.png)
![Preview, dark theme](docs/vista-previa-oscuro.png)
![Preview, colored backgrounds](docs/vista-previa-fondo.png)

## Requirements

- Zabbix 7.0 (tested on 7.0.32 with MariaDB 10.11).
- Numeric items (float or unsigned integer).

## Installation

1. Copy the `kpi_card` folder to `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Select **KPI card** and click **Enable**.

## Settings

| Field | What it does |
|---|---|
| Item | Numeric item to show. With **Override host** it takes the item with the same key on the host you pick on the dashboard. |
| Show | Label, sparkline, change in period, min/avg/max and data time. If you uncheck everything, only the number remains. |
| Label | Text above the value. Empty = item name. |
| Period | 1 h, 3 h, 6 h, 12 h, 1 d, 7 d or 30 d. Used by the sparkline, the change and min/avg/max. |
| Sparkline points | Each point (about 60 per period) is the average, maximum or minimum of its interval. |
| When the value rises it is | Good (green arrow), Bad (red arrow) or Neutral. E.g. traffic = Good, CPU = Bad. |
| Decimals, Units | Number format. Empty units = the item's (with automatic K, M, G). |
| Value size (%) | Size of the number relative to the card height. |
| Smaller units | Shows the units (%, Mbps...) smaller than the number. On by default. |
| Background color | Fixed card color, with white text and sparkline. Empty = theme background. |
| Gradient background | Adds a soft diagonal gradient to the background color. Off = flat color. |
| Sparkline color, Fill under the line | Line color and whether the area below it is filled. |
| No data after (min) | If the last value is older, the number is dimmed and has no threshold color. 0 = don't check. |
| Thresholds | List of value + color. The color of the highest threshold the value reached is used. Accepts suffixes (`10M`, `1G`, `5m`). |
| Threshold color on | Only the number, or the whole background (text and sparkline turn white). On the background, the threshold color replaces the fixed background color. |

## Notes

- History is read from *history* or *trends* depending on the period and the item's retention, just like Zabbix graphs.
- The % change compares the first point of the period with the last value.
- The texts follow the language of the user's profile (Spanish, or English for any other language).

## Changes

- **1.0.1**: the module name in *Administration › General › Modules* is now in English (**KPI card**).
- **1.0.0**: first version.

## License

MIT, see [LICENSE](../LICENSE).
