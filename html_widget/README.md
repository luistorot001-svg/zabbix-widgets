# HTML widget

**English** | [Español](README.es.md)

Dashboard widget for **Zabbix 7.0** that shows the HTML you write: titles, notices, links, logos or
any formatted block of text.

Built for Zabbix 7.0 and checked against the source code of that version.

The form follows each Zabbix user's language: Spanish if the user has Spanish and English for any
other language.

## Install

1. Copy the `html_widget` folder to `/usr/share/zabbix/modules/`:
   ```
   cp -r html_widget /usr/share/zabbix/modules/
   ```
2. In Zabbix: **Administration › General › Modules › Scan directory**.
3. Select "HTML" and click **Enable**.

## Use

On a dashboard: **Edit dashboard › Add widget › Type: HTML** and write the content in **HTML content**.
Optionally pick a **Background color** for the whole widget. Example:

```html
<div style="text-align:center;padding:12px">
  <h2 style="margin:0">Monitoring center</h2>
  <p style="margin:4px 0 0">On call: ext. 100</p>
</div>
```

## Limits

- Up to **2048 characters** per widget: that is the size of the field where Zabbix 7.0 stores
  widget values (`widget_field.value_str`).
- Meant for HTML and CSS. Not tested with JavaScript.

## Security

The content is shown **as is, without filtering**. Anyone who can edit the dashboard can insert
HTML that everyone who opens it will see. Use it on dashboards that only trusted people edit.

## Changes

- **3.1.0**: the form follows the user's language (Spanish or English); module description in English.

## Files

| File | What it is |
|---|---|
| `manifest.json` | Widget data |
| `Widget.php` | Widget class (default name and language) |
| `includes/WidgetForm.php` | "HTML content" and "Background color" fields |
| `actions/WidgetView.php` | Passes the content to the view |
| `views/widget.edit.php`, `views/widget.edit.js.php` | Edit form and color picker |
| `views/widget.view.php` | Shows the content |
| `assets/css/widget.css` | Makes the content fill the whole widget, scrolling if it doesn't fit |
