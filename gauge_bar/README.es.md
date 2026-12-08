# Indicador y barras (gauge_bar)

[English](README.md) | **Español**

Widget de dashboard para **Zabbix 7.0** que muestra el último valor de uno o varios ítems numéricos como:

- **Indicador**: un arco por ítem, con un anillo exterior que marca los rangos de los umbrales.
- **Barras horizontales** o **barras verticales**, en tres estilos: **degradado** (colores de la escala),
  **básico** (color sólido del valor actual) o **LCD** (celdas encendidas sobre la escala apagada).

El valor y el relleno toman el color del umbral más alto alcanzado. Clic en un ítem abre su gráfica.

![Vista previa, tema oscuro](docs/vista-previa-oscuro.png)
![Vista previa, tema claro](docs/vista-previa-claro.png)

## Requisitos

- Zabbix 7.0 (probado en 7.0.32 con MariaDB 10.11).
- Ítems numéricos (flotante o entero sin signo).

## Instalación

1. Copia la carpeta `gauge_bar` a `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Marca **Gauge and bar gauge** y pulsa **Enable**.

## Ajustes

| Campo | Qué hace |
|---|---|
| Ítems por | **Lista de ítems** (eliges cada ítem, con Especificar equipo) o **Patrones de ítem** (grupos con subgrupos, equipos, etiquetas de equipo, patrones de nombre con `*`, etiquetas de ítem, equipos en mantenimiento), como el widget Honeycomb. Hasta 50 ítems, ordenados por equipo y nombre con patrones. |
| Forma | Indicador, Barras horizontales o Barras verticales. |
| Estilo de barra | Degradado, Básico o LCD (solo barras). |
| Mínimo, Máximo | Escala. Máximo vacío = el valor actual más alto. |
| Nombre | Ítem, Equipo: ítem, o Equipo. |
| Decimales, Unidades | Formato del número. Unidades vacías = las del ítem (con K, M, G). |
| Color base | Color por debajo del primer umbral. |
| Umbrales | Lista de valor + color. Acepta sufijos (`10M`, `1G`). Usa las unidades del primer ítem para leer `K`/`Ki`. |
| Mostrar marcas de umbral | Anillo fino (indicador) o línea (barras horizontales) con los rangos de los umbrales. |

## Licencia

MIT, ver [LICENSE](../LICENSE).
