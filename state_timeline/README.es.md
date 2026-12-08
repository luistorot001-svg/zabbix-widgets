# Línea de tiempo de estados (state_timeline)

[English](README.md) | **Español**

Widget de dashboard para **Zabbix 7.0** que dibuja una barra por ítem con lo que pasó en el periodo:
verde = UP, rojo = DOWN, ámbar = otro valor, gris rayado = sin datos. A la derecha muestra el **% UP**.

Útil para ver de un vistazo las caídas de enlaces WAN, túneles VPN, servicios o equipos en las últimas horas o días.

![Vista previa, tema claro](docs/vista-previa-claro.png)
![Vista previa, tema oscuro](docs/vista-previa-oscuro.png)

## Requisitos

- Zabbix 7.0 (probado en 7.0.32 con MariaDB 10.11).
- Ítems numéricos o de texto (por ejemplo `net.if.status`, `icmpping`, un estado `up`/`down`).
- El periodo usa el **historial** del ítem. Si eliges 30 d y el ítem guarda historial 7 d, lo anterior sale "sin datos".

## Instalación

1. Copia la carpeta `state_timeline` a `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Marca **State timeline** y pulsa **Enable**.

## Ajustes

| Campo | Qué hace |
|---|---|
| Ítems por | **Lista de ítems**: eliges cada ítem a mano. **Patrones de ítem**: busca los ítems por nombre, como el widget Honeycomb. |
| Ítems *(lista)* | Uno o varios ítems, una fila cada uno, en el orden en que los eliges (máximo 50). Con **Especificar equipo** toma los ítems con las mismas claves en el equipo elegido. |
| Grupos de equipos, Equipos, Etiquetas de equipo *(patrones)* | Filtros opcionales de los equipos donde buscar. Incluye subgrupos. Vacío = todos los equipos monitoreados. |
| Patrones de ítem *(patrones)* | Nombres de ítem a buscar; `*` es comodín (`*ping*`, `Interface * status`). Solo `*` = todos los ítems. Las filas salen ordenadas por equipo y nombre; si coinciden más de 50, se muestran las primeras 50 con un aviso. |
| Etiquetas de ítem *(patrones)* | Filtro opcional por etiquetas del ítem. |
| Mostrar equipos en mantenimiento *(patrones)* | Apagado por defecto: deja fuera los equipos en mantenimiento. |
| Periodo | 1 h, 3 h, 6 h, 12 h, 1 d, 3 d, 7 d, 14 d o 30 d. |
| Valores UP | Lista separada por comas. Compara el valor y también su texto de mapeo (value map). Los números se comparan como número (`1` = `1.0`). |
| Valores DOWN | Lista separada por comas. Vacío = todo lo que no sea UP es DOWN. Si la llenas, lo que no esté en ninguna lista sale como "otro valor". |
| Nombre de la fila | Ítem, Equipo: ítem, o Equipo. Clic en el nombre abre el historial del ítem. |
| Mostrar % UP | Tiempo UP entre el tiempo con datos (los huecos no cuentan). |
| Mostrar eje de tiempo | Marcas de hora (o de día en periodos largos) bajo las barras. |
| Hueco sin datos (min) | Si entre dos valores pasa más que esto, el tramo se marca "sin datos". Ponlo arriba del intervalo de actualización del ítem. |
| Alto de la barra, colores | Apariencia. |

Al pasar el mouse sobre un tramo se ve el estado, el valor, las horas de inicio y fin y la duración.

## Licencia

MIT, ver [LICENSE](../LICENSE).
