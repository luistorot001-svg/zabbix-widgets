# Tarjeta KPI (kpi_card)

[English](README.md) | **Español**

Widget de dashboard para **Zabbix 7.0** que muestra el valor de un ítem numérico en grande, con:

- **Mini gráfica** (sparkline) del periodo elegido, a lo ancho de la tarjeta.
- **Cambio en el periodo** en %, con flecha verde o roja según si subir es bueno o malo.
- **Mín / prom / máx** del periodo (opcional).
- **Umbrales** de color, que pintan el número o todo el fondo de la tarjeta.
- Clic en la tarjeta: abre la gráfica del ítem.

![Vista previa, tema claro](docs/vista-previa-claro.png)
![Vista previa, tema oscuro](docs/vista-previa-oscuro.png)
![Vista previa, fondos de color](docs/vista-previa-fondo.png)

## Requisitos

- Zabbix 7.0 (probado en 7.0.32 con MariaDB 10.11).
- Ítems numéricos (flotante o entero sin signo).

## Instalación

1. Copia la carpeta `kpi_card` a `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Marca **KPI card** y pulsa **Enable**.

## Ajustes

| Campo | Qué hace |
|---|---|
| Ítem | Ítem numérico a mostrar. Con **Especificar equipo** (override host) toma el ítem con la misma clave en el equipo que elijas en el dashboard. |
| Mostrar | Etiqueta, mini gráfica, cambio en el periodo, mín/prom/máx y hora del dato. Si desmarcas todo, queda solo el número. |
| Etiqueta | Texto encima del valor. Vacío = nombre del ítem. |
| Periodo | 1 h, 3 h, 6 h, 12 h, 1 d, 7 d o 30 d. Lo usan la mini gráfica, el cambio y mín/prom/máx. |
| Puntos de la gráfica | Cada punto (unos 60 por periodo) es el promedio, máximo o mínimo de su intervalo. |
| Si el valor sube es | Bueno (flecha verde), Malo (flecha roja) o Neutral. Ej.: tráfico = Bueno, CPU = Malo. |
| Decimales, Unidades | Formato del número. Unidades vacías = las del ítem (con K, M, G automáticos). |
| Tamaño del valor (%) | Tamaño del número respecto al alto de la tarjeta. |
| Unidades más pequeñas | Muestra las unidades (%, Mbps...) más chicas que el número. Activado por defecto. |
| Color de fondo | Color fijo de la tarjeta, con texto y gráfica en blanco. Vacío = fondo del tema. |
| Fondo con degradado | Agrega un degradado diagonal suave al color de fondo. Desactivado = color plano. |
| Color de la gráfica, Rellenar | Color de la línea y si se rellena el área debajo. |
| Sin datos después de (min) | Si el último dato es más viejo, el número se ve atenuado y sin color de umbral. 0 = no revisar. |
| Umbrales | Lista de valor + color. Se usa el color del umbral más alto que el valor alcanzó. Acepta sufijos (`10M`, `1G`, `5m`). |
| Color del umbral en | Solo el número, o todo el fondo (texto y gráfica pasan a blanco). En el fondo, el color del umbral reemplaza al color de fondo fijo. |

## Notas

- El historial se lee de *history* o *trends* según el periodo y la retención del ítem, igual que las gráficas de Zabbix.
- El cambio en % compara el primer punto del periodo con el último valor.
- Los textos siguen el idioma del perfil del usuario (español, o inglés con cualquier otro idioma).

## Cambios

- **1.0.1**: el nombre del módulo en *Administration › General › Modules* pasa a inglés (**KPI card**).
- **1.0.0**: primera versión.

## Licencia

MIT, ver [LICENSE](../LICENSE).
