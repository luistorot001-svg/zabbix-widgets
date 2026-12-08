# Estado por grupo (group_status)

[English](README.md) | **Español**

Widget de dashboard para **Zabbix 7.0** que muestra **una tarjeta por grupo de equipos (o por equipo)**, pintada
del color de su problema activo más grave, con los colores de severidad configurados en Zabbix. Verde si no hay problemas.

Cada tarjeta puede mostrar el conteo de problemas por severidad y cuántos equipos están OK (por ejemplo
"1 de 3 equipos OK"). Clic en la tarjeta abre **Monitoring › Problems** filtrado por ese grupo o equipo.

Útil como vista de NOC por cliente, sitio o tipo de equipo.

![Vista previa, tema claro](docs/vista-previa-claro.png)
![Vista previa, tema oscuro](docs/vista-previa-oscuro.png)

## Requisitos

- Zabbix 7.0 (probado en 7.0.32 con MariaDB 10.11).

## Instalación

1. Copia la carpeta `group_status` a `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Marca **Group status** y pulsa **Enable**.

## Ajustes

| Campo | Qué hace |
|---|---|
| Una tarjeta por | **Grupo de equipos** o **Equipo**. |
| Grupos de equipos | Grupos a mostrar (una tarjeta cada uno). Vacío = una tarjeta por cada grupo que tenga algún equipo que coincida. En modo Equipo, filtra qué equipos salen. |
| Equipos, Etiquetas de equipo | Filtros opcionales de los equipos que se cuentan. Solo cuenta equipos monitoreados. |
| Incluir subgrupos | La tarjeta de un grupo cuenta también los equipos de sus subgrupos (`Clientes` incluye `Clientes/ACME`). |
| Nombre corto del grupo | Muestra solo la última parte del nombre (`Clientes/ACME` → `ACME`). |
| Severidad mínima | Los problemas de menor severidad no se toman en cuenta. |
| Contar problemas reconocidos / suprimidos | Si los problemas reconocidos, o suprimidos por mantenimiento, pintan la tarjeta. |
| Mostrar | Problemas por severidad, y Equipos OK. |
| Ordenar por | Nombre, o Gravedad (el peor primero y luego por nombre). |
| Estilo | **Fondo de color** (texto blanco con degradado suave) o **Borde de color** (fondo del tema con una franja de color). |
| Ancho mínimo de tarjeta | Las tarjetas llenan el widget; el número de columnas depende de este ancho. |
| Texto / color sin problemas, Color sin equipos | Texto y colores de tarjetas sin problemas o sin equipos. |

Se muestran hasta 100 tarjetas. Los problemas "síntoma" (correlación causa/síntoma) no se cuentan, solo las causas.

## Licencia

MIT, ver [LICENSE](../LICENSE).
