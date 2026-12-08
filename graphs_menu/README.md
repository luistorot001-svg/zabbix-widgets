# Graphs menu shortcut

**English** | [Español](README.es.md)

Module for **Zabbix 7.0** that adds a **Graphs** entry to the **Monitoring** menu, right below **Hosts**.

In Zabbix 7.0 the graphs view has no menu entry of its own: you can only reach it from
**Monitoring › Hosts**, through each host's *Graphs* link. This module puts that same view one click away.

```
Monitoring
├── Problems
├── Hosts
├── Graphs      ← new
├── Latest data
├── Maps
└── Discovery
```

It opens the native `zabbix.php?action=charts.view` view. There you pick one or more hosts in the filter
and Zabbix remembers the selection per user, so next time it opens with the same hosts.

## What it does and doesn't do

- It only adds a menu entry. It doesn't create pages, query the database or write anything.
- It respects roles: if the user's role has no access to **Monitoring › Hosts**, the entry doesn't
  appear (the graphs view requires that same permission).
- The text uses Zabbix's translation for each user's language (in Spanish it shows as **Gráficos**,
  below **Equipos**).
- Disabling the module removes the entry.
- While you are in the graphs view, the menu still highlights **Hosts**, just like Zabbix without the
  module, because Zabbix assigns that view to Hosts.

## Requirements

- Zabbix 7.0 (frontend with `manifest_version` 2.0). It doesn't work on 6.0.

## Installation

Commands for a server with the official Zabbix packages on RHEL/CentOS, as root.

1. Download the repository and copy the module folder to the frontend modules folder:

   ```bash
   # Download the repository into /tmp
   cd /tmp && git clone https://github.com/luistorot001-svg/zabbix-widgets.git

   # Copy only this module to the Zabbix modules folder
   cp -r /tmp/zabbix-widgets/graphs_menu /usr/share/zabbix/modules/

   # Give the files the same owner as the rest of the frontend (root on RHEL/CentOS packages)
   chown -R root:root /usr/share/zabbix/modules/graphs_menu

   # Check the files are there: manifest.json, Module.php and the READMEs
   ls -l /usr/share/zabbix/modules/graphs_menu
   ```

2. In Zabbix: **Administration › General › Modules › Scan directory**.
3. Find **Graphs menu shortcut**, select it and click **Enable**.
4. Reload the page: **Monitoring › Graphs** appears below Hosts.

No need to restart Nginx, PHP-FPM or the Zabbix server.

## Uninstall

1. **Administration › General › Modules**, select **Graphs menu shortcut** and click **Disable**.
2. If you want to delete the files:

   ```bash
   rm -r /usr/share/zabbix/modules/graphs_menu
   ```

## How it works

`Module.php` uses the Zabbix 7.0 module API: in `init()` it gets the main menu
(`APP::Component()->get('menu.main')`), finds **Monitoring** and inserts a `CMenuItem` with the
`charts.view` action after **Hosts** using `insertAfter()`. Tested against the menu classes in the
Zabbix 7.0 source code (`release/7.0` branch).
