# Status light UP/DOWN

**English** | [Español](README.es.md)

Dashboard widget for **Zabbix 7.0** that shows an item's state as a traffic light: green when it is
up, red when it is down and gray when there is no data.
It works for any "up/down" item: ICMP ping, SNMP interface status (`ifOperStatus`), the status of a
service, a WAN link, a tunnel, etc.

![Preview](docs/preview.png)

## Language

The widget follows each Zabbix user's language (**User settings › Profile › Language**): Spanish if
the user has Spanish and English for any other language. It changes the widget name, the
configuration form and the default texts (`SIN DATOS` / `NO DATA`). If you write your own
UP/DOWN/no data texts, they are shown as they are in any language.

## Requirements

- Zabbix 7.0 (frontend with `manifest_version` 2.0). It doesn't work on 6.0.
- PHP 8.0 or later (the one the Zabbix frontend already uses).

## Installation

1. Copy the `status_light` folder to the frontend modules folder.
   In the official packages it is `/usr/share/zabbix/modules/`:

   ```bash
   # Copy the widget into the Zabbix modules folder
   cp -r status_light /usr/share/zabbix/modules/

   # Give the files the same owner as the rest of the frontend (root on RHEL/CentOS packages)
   chown -R root:root /usr/share/zabbix/modules/status_light
   ```

2. In Zabbix: **Administration › General › Modules › Scan directory**.
3. Find **Status light UP/DOWN**, select it and click **Enable**.
4. On a dashboard: **Edit dashboard › Add widget › Status light UP/DOWN**.

## Configuration

| Field | What it does | Default |
|---|---|---|
| **Item** | The item to watch. Accepts numeric, text, character and log. | (required) |
| **Override host** | Uses the item with the same key on another host (or the host you pick on the dashboard). | empty |
| **UP values** | Comma-separated list. If the last value matches any of them, the light turns green. | `1` |
| **DOWN values** | Comma-separated list. If empty, **anything that isn't UP is DOWN**. If you fill it, anything matching neither list shows as "no data". | empty |
| **Style** | *Full background* paints the whole widget. *Circle* draws a light with the text next to it. | Full background |
| **Circle size (%)** | Light diameter, as % of the widget's shorter side. Only with the *Circle* style. | 70 |
| **Text size (%)** | Height of the status text, as % of the widget height. | 35 |
| **Show** | Which text appears: *State* (UP/DOWN), *Value* (the real data, with its value mapping) and *Data time*. | State. You can uncheck all three so only the color shows. |
| **UP / DOWN / No data texts** | What is written in each state. For example `ONLINE`, `OFFLINE`, `ACTIVE`. | `UP`, `DOWN`, `NO DATA` |
| **UP / DOWN / No data colors** | Color of each state. | green `1E9E4A`, red `D32F2F`, gray `7F8C8D` |
| **Text color** | Text color in the *Full background* style. | white |
| **No data after (min)** | How long without new values counts as "no data". Examples: `10` = 10 min, `60` = 1 h, `1440` = 1 day, `4320` = 3 days (maximum 525600 = 365 days). With `0` it uses the *Max history display period* from *Administration › General › GUI* (24 h by default). | 0 |
| **Blink when DOWN** | Makes the indicator blink when it is DOWN. | off |

The widget is resized like any other: by dragging its corner in edit mode.
The text and the light adjust to the size automatically.

Clicking the light opens the item history (graph if numeric, values if text).

### How it picks the color

1. If there is no value within *No data after* (or, when it is `0`, within the *Max history display period*): **no data**.
2. If the value is in *UP values*: **UP**.
3. If *DOWN values* is empty, or the value is in that list: **DOWN**.
4. Otherwise: **no data**.

Comparisons accept the raw value **or** its value mapping text, case-insensitive. Numbers are
compared as numbers (`1` equals `1.0000`).

### Examples

| Item | UP values | DOWN values |
|---|---|---|
| ICMP ping (`icmpping`) | `1` | empty |
| SNMP interface (`ifOperStatus`, 1 = up, 2 = down) | `1` | empty, or `2` if you want other states in gray |
| Service with text `running` / `stopped` | `running` | empty |
| Item with value mapping `Up` / `Down` | `up` | `down` |

## Files

```
status_light/
├── manifest.json            Module data for Zabbix
├── Widget.php               Widget class and constants
├── includes/WidgetForm.php  Form fields and validation
├── actions/WidgetView.php   Reads the last value and decides the state
├── views/widget.edit.php    Configuration form
├── views/widget.edit.js.php Form color pickers
├── views/widget.view.php    Draws the light
└── assets/                  CSS and JavaScript
```

## License

MIT, see [LICENSE](../LICENSE).

## Changes

- **1.2.0**: *No data after (min)* now controls the whole time without values that counts as "no data". Before, it could not go past 24 h (the global history period); now it accepts up to 365 days.
- **1.1.1**: the module name in *Administration › General › Modules* is now in English (**Status light UP/DOWN**).
- **1.1.0**: the widget and its form follow the user's language (Spanish or English).
- **1.0.1**: all three *Show* boxes can be unchecked to see only the color.
- **1.0.0**: first version.
