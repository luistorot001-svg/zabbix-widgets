# Shortcut

**English** | [Español](README.es.md)

Dashboard widget for **Zabbix 7.0** that shows a card with an **icon or an image (logo)** and a
label. The **link is optional**:

- **With a link**, the card is a button that opens another dashboard, a Zabbix page or an external
  URL (in the same tab or a new one).
- **Without a link**, it is a way to put the company's or the customer's **logo** on the dashboard.

![Preview, light theme](docs/preview.png)

![Preview, dark theme](docs/preview-dark.png)

## Language and theme

- Follows each user's language (**User settings › Profile › Language**): Spanish if the user has
  Spanish, English for any other language. It changes the widget name and the form; your own texts
  are shown as they are.
- The default colors adapt to the user's light or dark theme. You can set a **different image for
  the dark theme** (for example a white logo).

## Requirements

- Zabbix 7.0 (frontend with `manifest_version` 2.0). It doesn't work on 6.0.
- PHP 8.0 or later (the one the Zabbix frontend already uses).

## Installation

Commands for a server with the official Zabbix packages on RHEL/CentOS, as root. They don't need `git`.

1. Download the repository and copy the widget folder:

   ```bash
   # Download the latest version of the repository (main branch) and extract it in /tmp
   cd /tmp && curl -L -o zabbix-widgets.tar.gz https://github.com/luistorot001-svg/zabbix-widgets/archive/refs/heads/main.tar.gz
   tar -xzf zabbix-widgets.tar.gz

   # Copy only this widget to the Zabbix modules folder
   cp -r /tmp/zabbix-widgets-main/shortcut_widget /usr/share/zabbix/modules/

   # Give the files the same owner as the rest of the frontend (root on RHEL/CentOS packages)
   chown -R root:root /usr/share/zabbix/modules/shortcut_widget

   # Check that manifest.json is there
   ls -l /usr/share/zabbix/modules/shortcut_widget
   ```

2. In Zabbix: **Administration › General › Modules › Scan directory**.
3. Find **Shortcut**, select it and click **Enable**.
4. On a dashboard: **Edit dashboard › Add widget › Shortcut**.

No need to restart Nginx, PHP-FPM or the Zabbix server.

## Adding a logo

The simplest way is to upload the logo to Zabbix, without touching the server:

1. **Administration › General › Images**, under **Type** choose **Background** and click **Create background**.
2. Give it a name (for example `Logo`), choose the file in **Upload** and click **Add**. Use PNG, JPEG or GIF;
   a PNG with a transparent background looks best in both themes.
3. In the widget: **Show › Zabbix image** and pick the image. *Background* images come first in the
   list; you can also use the icons that ship with Zabbix.
4. Leave **Label** empty and raise **Size (%)** to 80–100 so the logo fills the widget.
5. Optionally, uncheck **Show header** in the form to remove the bar with the widget name.

You can also use **Image by URL** (`https://…` or a path inside Zabbix such as `imgs/logo.png`).
SVG images can be used with a URL.

## Configuration

| Field | What it does |
|---|---|
| Show | **Icon**, **Zabbix image**, **Image by URL** or **Text only** |
| Icon | One of the 20 included icons (see the preview) |
| Image / Image for dark theme | Image from *Administration › General › Images*. The dark theme one is optional |
| Image URL / URL for dark theme | Image address. The dark theme one is optional |
| Size (%) | Size of the icon or image relative to the widget. 40 by default |
| Label | Main text. Optional if an image is shown |
| Description | Second, smaller line. Optional |
| Layout | Icon or image **above the text** or **on the left** |
| Text size (%) | Relative to the widget height. 16 by default |
| Link | Optional. If empty, the card isn't clickable |
| Open in new tab | Only shown if there is a link |
| Colors | Background, icon and text. Empty = theme colors |

### Link examples

| To open | Link |
|---|---|
| Another dashboard | `zabbix.php?action=dashboard.view&dashboardid=5` (copy the number from the address bar when that dashboard is open) |
| Problems | `zabbix.php?action=problem.view` |
| Hosts | `zabbix.php?action=host.view` |
| An external site | `https://www.example.com` |

The link accepts global user macros (for example `{$PORTAL.URL}`), just like Zabbix's URL widget.
If URI scheme validation is enabled in *Administration › General › Other*, only the schemes allowed
there are accepted (by default `http`, `https`, `ftp`, `file`, `mailto`, `tel`, `ssh`).

## Uninstall

1. **Administration › General › Modules**, select **Shortcut** and click **Disable**.
2. Delete the folder: `rm -rf /usr/share/zabbix/modules/shortcut_widget`

## Files

| File | What it is |
|---|---|
| `manifest.json` | Widget data, default size and JS/CSS files |
| `Widget.php` | Widget class, icons and Spanish/English texts |
| `includes/WidgetForm.php` | Form fields and validation |
| `includes/CWidgetFieldImageSelect.php` | Zabbix image picker |
| `actions/WidgetView.php` | Resolves the link and the image |
| `views/widget.edit.php`, `views/widget.edit.js.php` | Edit form |
| `views/widget.view.php` | Builds the card |
| `assets/js/class.widget.js` | Removes the padding so the card covers the whole widget |
| `assets/css/widget.css` | Styles, including dark theme colors |
