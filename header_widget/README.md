# Header widget

**English** | [Español](README.es.md)

Dashboard widget for **Zabbix 7.0** that puts a header at the top of the dashboard: title, optional
subtitle and optional logo, with configurable colors, alignment and size.

Unlike the [HTML widget](../html_widget/), no code is written here: everything is filled in the form
and the text is escaped, so it is safe even if other people edit the dashboard.

## Language

The widget follows each Zabbix user's language (**User settings › Profile › Language**): Spanish if
the user has Spanish (*Cabecera*) and English for any other language (*Header*). It changes the
widget name and the form; your own texts are shown as they are.

## Install

1. Copy the `header_widget` folder to `/usr/share/zabbix/modules/`:
   ```
   cp -r header_widget /usr/share/zabbix/modules/
   ```
2. In Zabbix: **Administration › General › Modules › Scan directory**.
3. Select **Header** and click **Enable**.

## Use

On a dashboard: **Edit dashboard › Add widget › Type: Header**. It is created full width (72 columns)
and 2 rows high; you can resize it by dragging the corner.

| Field | What it does |
|---|---|
| Title | Main text (required) |
| Subtitle | Second, smaller line |
| Logo URL | Image to the left of the title (`https://…` or a path inside Zabbix, e.g. `imgs/logo.png`) |
| Alignment | Left, center or right |
| Title size (px) | From 10 to 96, 28 by default |
| Bold title | On by default |
| Background color / Text color | Empty = Zabbix theme colors |

Tip: in the widget form, uncheck **Show header** so the bar with the widget name doesn't appear above the header.

## Changes

- **1.1.0**: the widget and its form follow the user's language (Spanish or English).
- **1.0.0**: first version.

## Files

| File | What it is |
|---|---|
| `manifest.json` | Widget data, default size and JS/CSS files |
| `Widget.php` | Widget class, alignment constants and language |
| `includes/WidgetForm.php` | Form fields and logo validation |
| `actions/WidgetView.php` | Passes the configuration to the view |
| `views/widget.edit.php`, `views/widget.edit.js.php` | Edit form and color pickers |
| `views/widget.view.php` | Builds the header |
| `assets/js/class.widget.js` | Removes the padding so the background color covers the whole widget |
| `assets/css/widget.css` | Header styles |
