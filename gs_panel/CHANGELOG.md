# Changelog

**English** | [Español](CHANGELOG.es.md)

## 2.5.0
- The **Problems from** menu only lists the severities used by the template's triggers (and trigger prototypes), plus All. If the saved severity is no longer used, the next higher one is selected, which filters the same way.

## 2.4.2
- Grid view: removed the color legend above the tiles. It repeated the summary cards at the top and looked like a second set of filters.

## 2.4.1
- The module name and description in `manifest.json` are now in English
  (**Grandstream phone panel**). This is what shows in *Administration › General › Modules*; the
  panel still follows each user's language as before.
- README and CHANGELOG in English (`README.md`, `CHANGELOG.md`) and Spanish (`README.es.md`, `CHANGELOG.es.md`).

## 2.4.0
- Click a list column title (Extension, Phone, Model, Available, DND, Registered or the variable
  column) to sort by it ascending or A to Z; another click reverses the order. An arrow next to the
  title shows the column and direction. Phones with no data in that column always go last. In the
  variable column, Problems is sorted by severity, and Latency and Loss by their numeric value.
  Each browser remembers the chosen order. Until a column is chosen, the usual order is used
  (phones with faults first).

## 2.3.1
- Fixes a non-Super admin user getting a "can't see the template" error and 0 phones even with
  permission on the phones' host groups. In Zabbix 7.0 `template.get` only returns templates from
  template groups the user has permission on, so the panel no longer uses it: it reads only the
  template ID and requests the phones with `host.get`, which still applies the user's permissions.
  Permission on template groups is no longer needed.

## 2.3.0
- New **Problems from** selector next to the group: picks the minimum severity of the problems
  shown (All, Information, Warning, Average, High, Disaster). Problems below it don't count in the
  "With problems" card, the grid colors, the Problems column or the details.
- The chosen group and severity are saved in the user's Zabbix profile (new `gs.panel.pref` action,
  with CSRF token), so they are kept when you come back to the page, on any browser or computer.
- Fixes the chosen group going back to "All" when opening the page: the first render, before data
  arrived, erased the saved group.

## 2.2.0
- The panel follows each Zabbix user's language: Spanish if the user has Spanish and English for
  any other language. It applies to the menu (Teléfonos / Phones), the page title, every text and
  date in the panel and the error messages. The language is read from `CWebUser::getLang()` in PHP
  and from the `lang` attribute of `<html>` in the browser, which Zabbix 7.0 fills with the same
  value. The English severity names are Zabbix's own (Not classified, Information, Warning,
  Average, High, Disaster).
- Host, account, group and problem names are shown exactly as they are in Zabbix.
- "Powered on" is removed from the variable column and the details. The data came from
  `gs.snmp.uptime`, which is the time since the SNMP agent started, not the phone. On GRP2613 and
  GXV34xx that agent restarts by itself, and a phone that had been on for days showed minutes. The
  item is still used for the time of the last reading.

## 2.1.0
- Colors follow each user's theme: Blue, Dark, High-contrast light and High-contrast dark. They are
  read from the `theme` attribute Zabbix 7.0 sets on the `<html>` tag, and the base colors
  (background, surface, lines and text) are those of each Zabbix theme. In high contrast, pills
  have a border so they don't rely on color alone.
- Summary cards at the top: Phones, Available, Not responding, Not registered, With DND,
  With problems and In maintenance (only if any). Clicking filters the list and the grid; another
  click removes the filter. "Phones" clears all filters.
- **Grid** view: one tile per phone with its extension and a color (green, amber, red or gray),
  sorted by extension. Hovering shows the name and status; clicking opens that phone in the list.
  Each browser remembers the chosen view.
- The extension is now its own column, with a search box. "Phone" searches by host name (or its IP,
  if the host is named that way) and account name.
- The IP column was removed. It is now an option of the variable column, with prefix search
  (for example `172.17.69.`).
- Includes 2.0.1: if the phone doesn't report model or MAC over SNMP (GXV34xx), the template's
  `gs.web.model` and `gs.web.mac` items are used.

## 2.0.0
- Ported to Zabbix 7.0: `manifest_version` 2.0, `Zabbix\Core\CModule`, page with `CHtmlPage`
  and `disableCsrfValidation()` (replaces `disableSIDValidation()`, which no longer exists in 7.0).
- The host query uses `selectHostGroups` (`selectGroups` is deprecated in 7.0).
- The `Grandstream IP Phone by HTTP` v1.7.2 template is included in `template/`.
- First public release.

## 1.2.0 (Zabbix 6.0)
- Variable last column: Problems, Latency, Loss, Powered on, Firmware, SIP server, Extensions, MAC,
  Part number or Web API. Each browser remembers the choice.
- Filter by host group (only shown if the user can see more than one group).

## 1.1.0 (Zabbix 6.0)
- Label under the name only when something is not normal: in maintenance, old last reading or no readings.
- "Refresh every" menu: 30 s, 1, 3, 5 and 10 min.
- Model (menu filter) and IP (prefix filter) columns.

## 1.0.0 (Zabbix 6.0)
- First version: Monitoring > Phones page with per-phone status, filters and details.
