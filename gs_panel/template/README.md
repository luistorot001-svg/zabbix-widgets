# "Grandstream IP Phone by HTTP" template (Zabbix 7.0)

**English** | [Español](README.es.md)

Template required by the `gs_panel` panel. It queries Grandstream phones directly, without relying on
the PBX:

- **SNMP v2c**: per-SIP-account registration, DND, firmware, part number, model and MAC.
- **Web query** (Script item, every `{$GS.INTERVAL}`, 6 h by default): detects the family (GXP, GRP or GXV),
  discovers the accounts and reads the SIP server, Feature Key Sync, QoS (SIP and RTP DSCP), codecs and, on GXV, volumes.
- **Ping** (requires `fping` on the server or proxy): availability, loss and latency.

Tested by its author on GXP2130, GXP2135, GRP2613 and GXV3450. On GXP, RTP QoS is not validated.

The item, trigger and macro descriptions inside the template are in Spanish.

## Import

1. In Zabbix: **Data collection › Templates › Import** and choose `grandstream_ip_phone_by_http.yaml`.
2. Review the template macros (below), especially the SNMP community and the passwords.
3. Create each phone as a host with an **SNMP v2c** interface with its IP and link the template.

## On the phone

- SNMP enabled, with the same community as `{$SNMP_COMMUNITY}`.
- Remote Control (on GRP: *Network Settings › Advanced Settings*): **Action URI Support** enabled,
  **Popup Window Support** disabled and the IP of the Zabbix server or proxy in **Allowed IP List**.

## Main macros

| Macro | Default | What it is |
|---|---|---|
| `{$SNMP_COMMUNITY}` | `public` | SNMP community. **Change it** to your network's |
| `{$GS.PASSCODE:"GXP"}`, `{$GS.PASSCODE:"GRP"}`, `{$GS.PASSCODE:"GXV"}` | empty (secret) | Admin password per family |
| `{$GS.PASSCODE}` | empty (secret) | Fallback password if the family one is empty |
| `{$GS.WEBAPI.USER}` | `admin` | Phone web user |
| `{$GS.INTERVAL}` | `6h` | Web query frequency |
| `{$GS.TIMEOUT}` | `120s` | Maximum time for each web query |
| `{$GS.VOLUME.CALL.MAX}` / `{$GS.VOLUME.CALL.MIN}` | `8` / `1` | Volumen de llamada que avisa (solo GXV) |
| `{$GS.DND.MAX}` | `2h` | Time with DND on before alerting |
| `{$GS.ICMP.LOSS.WARN}` / `{$GS.ICMP.RTT.WARN}` | `20` / `0.15` | Loss (%) and latency (s) thresholds |

Each macro has its description inside the template.

## Web query alerts

The **"la API del teléfono no entrega datos"** alert (*the phone API is not returning data*, Warning) only fires
when **2 queries in a row** fail, so a single failure (timeout, busy session) doesn't raise an alert.

## Important

- The phone allows **a single web session**: each web query logs out whoever is on its page. That's why the query runs infrequently.
- If the password is wrong, the phone locks the admin out after several attempts. With empty passwords, the template doesn't try to log in.
- Calls in progress are not monitored.
