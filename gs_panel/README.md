# Grandstream phone panel

**English** | [Español](README.es.md)

Frontend module for **Zabbix 7.0** that adds a **Monitoring › Phones** page with the status of
Grandstream IP phones:

- **Summary cards**: phones, available, not responding, not registered, with DND, with problems and
  in maintenance. Clicking one filters the view.
- **List view**: one row per phone with Extension, Phone, Model, Available, DND, Registered and a
  column of your choice (problems, IP, latency, loss, firmware, SIP server, etc.). Every column has
  its own filter, and clicking a row opens the details (SIP accounts, active problems, network and
  device). Clicking a column title sorts the list by it (ascending or A-Z); another click reverses
  the order.
- **Grid view**: one tile per phone with its extension and a color, meant for a monitoring screen.
  Green = available and registered; amber = responds but has a problem (Warning or higher) or an
  unregistered account; red = no ping reply; gray = no data or in maintenance.
- Filter by host group, **minimum problem severity** (for example, only Average or higher) and
  auto-refresh (from 30 s to 10 min). The group and severity are saved in each user's Zabbix
  profile, so they are kept when you come back to the page, on any browser or computer.
- Adapts to each user's theme (Blue, Dark and both high-contrast themes).
- Follows each user's language: Spanish if the user has Spanish, English for any other. Host,
  account and problem names are shown exactly as they are in Zabbix.

- **Read-only** on hosts, items and triggers. It uses Zabbix's internal API with the permissions of
  the user viewing it: each user only sees the hosts in their groups. The only thing it writes is
  the user's own preference (group and severity) in their Zabbix profile (`profiles` table, keys
  `web.gs_panel.grupo` and `web.gs_panel.sev`), the same place Zabbix uses to remember filters.
- It doesn't change the Zabbix or web server configuration.

## Requirements

- Zabbix 7.0.
- Hosts with the **`Grandstream IP Phone by HTTP`** template, included in [`template/`](template/)
  (see its [README](template/README.md) to import it). If you use another template, it must have
  these items; its name is set in `actions/PanelData.php`, constant `TEMPLATE`:

| Item key | What the panel uses it for |
|---|---|
| `icmpping[,3]` | Available (1 = responds) |
| `icmppingsec[,10,,,,avg]` | Latency |
| `icmppingloss[,10]` | Loss |
| `gs.phone.dnd` | DND (1 = on) |
| `gs.account.reg[N]` | Registration of SIP account N (1 = registered). The extension goes in parentheses in the item name |
| `gs.account.server[N]` | SIP server of account N |
| `gs.accounts.extensions` | Extensions |
| `gs.snmp.uptime` | Only to know when the last reading was (it is the SNMP agent's uptime, not the phone's, so it isn't shown) |
| `gs.cti.response` | Web API |
| `gs.inv.model`, `gs.inv.firmware`, `gs.inv.mac`, `gs.inv.partnumber` | Device data |
| `gs.web.model`, `gs.web.mac` (optional) | Fallback for model and MAC when `sysName` is empty (GXV34xx) |

If any is missing, that column or field shows "No data"; everything else works.

## Install

1. Copy the `gs_panel` folder to the frontend modules folder. In the official packages it is
   `/usr/share/zabbix/modules/`:
   ```
   cp -r gs_panel /usr/share/zabbix/modules/
   ```
2. In Zabbix: **Administration › General › Modules › Scan directory**.
3. Find **Grandstream phone panel**, select it and click **Enable**.
4. Open **Monitoring › Phones**.

## Upgrade from a previous version

1. Delete the old folder and copy the new one (so no unused files are left behind):
   ```
   rm -rf /usr/share/zabbix/modules/gs_panel
   cp -r gs_panel /usr/share/zabbix/modules/
   ```
2. In Zabbix: **Administration › General › Modules › Scan directory**. The module stays enabled.
3. Reload **Monitoring › Phones** with Ctrl+F5.

## Settings

At the top of `actions/PanelData.php`:

- `TEMPLATE`: name of the template the phones must have.
- `GRUPO`: limits the panel to one host group. Empty = every group the user can see.

## Permissions for other users

The user needs read permission on the phones' host group, and their role must allow the module
(**Users › User roles › Access to UI elements / modules**). No permission on template groups is
needed: the panel only uses the template ID to find the hosts.

## Disable or remove

**Administration › General › Modules**, select the module and click **Disable**: the "Phones" menu
entry disappears. To remove it completely, disable it and delete the `modules/gs_panel` folder.

## Privacy

The page loads the Comfortaa, JetBrains Mono and Poppins fonts from Google Fonts. If your network
has no internet access, the panel works the same with the system fonts.

## Files

| File | What it is |
|---|---|
| `manifest.json` | Module data and version |
| `Module.php` | Adds "Phones" to the Monitoring menu |
| `actions/PanelView.php` | The page |
| `actions/PanelData.php` | JSON data (`zabbix.php?action=gs.panel.data`) and settings |
| `views/` | Views for both actions |
| `assets/` | Panel HTML, CSS and JavaScript |

## Changes

See [CHANGELOG.md](CHANGELOG.md).
