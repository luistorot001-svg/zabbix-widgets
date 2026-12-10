# Estado de triggers (trigger_status)

[English](README.md) | **Español**

Widget de dashboard para **Zabbix 7.0** que se ve como el widget *Host availability* de Zabbix, pero sus conteos
salen de los **triggers**: cuántos equipos (o triggers) están en **Problema**, **OK** o **Desconocido**. Cada
columna se puede mostrar u ocultar, renombrar y cambiar de color.

![Vista previa, tema claro](docs/vista-previa-claro.png)
![Vista previa, tema oscuro](docs/vista-previa-oscuro.png)

## Requisitos

- Zabbix 7.0 (probado en 7.0.32 con MariaDB 10.11).

## Instalación

1. Copia la carpeta `trigger_status` a `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Selecciona **Trigger status** y dale **Enable**.

## Configuración

| Campo | Qué hace |
|---|---|
| Grupos de equipos, Equipos, Etiquetas de equipo | Qué equipos se usan. Los grupos incluyen sus subgrupos. |
| Incluir equipos en mantenimiento | Apagado por defecto. |
| Filas | **Total** (una fila), **Por patrón** (una fila por línea de *Patrones de trigger*), **Por grupo** (una fila por grupo elegido, o por cada grupo de los equipos si no eliges ninguno) o **Por severidad**. |
| Patrones de trigger | Uno por línea, acepta `*`; sin `*` significa "contiene". Para ponerle nombre a la fila: `Nombre=patrón`, por ejemplo `Ping=*ICMP*`. Con *Por patrón* cada línea es una fila; en las otras opciones las líneas filtran los triggers (vacío = todos). |
| Severidad mínima | Se ignoran los triggers de menor severidad. |
| Contar | **Equipos**: cada equipo cuenta una vez, en Problema si alguno de sus triggers está en problema, si no en Desconocido si alguno está desconocido, si no en OK. **Triggers**: cada trigger cuenta una vez. |
| Orientación | Horizontal (estados en columnas) o Vertical (estados en filas). |
| Atenuar celdas en cero | Los conteos en cero se ven tenues. |
| Columnas y colores | Para Problema, OK, Desconocido y Total: mostrar u ocultar, texto y color. Color vacío = color neutro del tema. El texto sobre celdas de color cambia entre blanco y oscuro para que se lea. |

Solo cuentan triggers habilitados de equipos e ítems monitoreados. Desconocido es un trigger en estado
*unknown* (por ejemplo, porque su ítem no es soportado). Al hacer clic en una celda se abre
*Monitoring › Problems* filtrado por los mismos grupos, equipos y severidades (y por nombre, si el patrón es un
texto simple).

## Licencia

MIT, ver [LICENSE](../LICENSE).
