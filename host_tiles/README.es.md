# Mosaico de equipos (host_tiles)

[English](README.md) | **Español**

Widget de dashboard para **Zabbix 7.0** que funciona como el widget Honeycomb de Zabbix, con dos cosas más:

- **Figura**: hexágonos, hexágonos redondeados, rectángulos o rectángulos redondeados.
- **Los nombres largos se ajustan a la figura**: el nombre se parte en varias líneas (en los espacios y
  después de `- _ . / : @`) y la letra se achica hasta que cabe dentro de la figura. Si ni con la letra mínima
  cabe, las líneas que sobran terminan en "…". También puedes elegir una sola línea, recortada con "…".

Cada celda es un ítem encontrado por patrón. El color sigue los umbrales y al hacer clic se abre la gráfica
del ítem (o sus valores, si es de texto). Al pasar el mouse se ve equipo, ítem, valor y hora.

![Vista previa, tema claro](docs/vista-previa-claro.png)
![Vista previa, tema oscuro](docs/vista-previa-oscuro.png)

Es un widget independiente escrito desde cero. No modifica ni reemplaza el Honeycomb de Zabbix.

## Requisitos

- Zabbix 7.0 (probado en 7.0.32 con MariaDB 10.11).

## Instalación

1. Copia la carpeta `host_tiles` a `/usr/share/zabbix/modules/`.
2. **Administration › General › Modules › Scan directory**.
3. Selecciona **Host tiles** y dale **Enable**.

## Configuración

| Campo | Qué hace |
|---|---|
| Grupos de equipos, Equipos, Etiquetas de equipo | Qué equipos se usan. Los grupos incluyen sus subgrupos. |
| Patrones de ítem | Nombres de ítem, acepta `*` (por ejemplo `*ICMP ping*` o `CPU*`). Obligatorio. |
| Etiquetas de ítem | Filtra ítems por etiqueta. |
| Mostrar equipos en mantenimiento | Apagado por defecto, igual que Honeycomb. |
| Figura | Hexágonos, Hexágonos redondeados, Rectángulos o Rectángulos redondeados. Los rectángulos llenan todo el widget y son los que mejor muestran nombres largos. |
| Redondeado (%) | Solo para hexágonos y rectángulos redondeados: radio de las esquinas como % del lado más corto de la celda (0–50, 12 por defecto). |
| Espaciado (px) | Espacio entre figuras (0–50, 4 por defecto). |
| Textos largos | **Ajustar a la figura** (varias líneas y letra más chica) o **Una línea (recortar)**. Aplica a etiquetas de Texto con tamaño Auto. |
| Mostrar | Etiqueta principal y/o secundaria. Al menos una. |
| Etiqueta principal / secundaria (Configuración avanzada) | **Tipo**: Texto o Valor. **Texto**: varias líneas y macros: `{HOST.NAME}`, `{HOST.HOST}`, `{HOST.IP}`, `{HOST.DNS}`, `{HOST.CONN}`, `{HOST.DESCRIPTION}`, `{ITEM.NAME}`, `{ITEM.KEY}`, `{ITEM.VALUE}`, `{ITEM.LASTVALUE}`, `{ITEM.UNITS}` e `{INVENTORY.*}` (por ejemplo `{INVENTORY.LOCATION}`). **Decimales**, **Mostrar unidades**, **Unidades** (vacío = las del ítem, con K, M, G) y **Posición** (antes o después del valor) para Valor. **Tamaño**: Auto, o Personalizado como % del área de texto de la celda. **Negrita** y **Color** (vacío = contraste automático). Por defecto: principal = Texto `{HOST.NAME}`, secundaria = Valor en negrita. Se aplican los mapeos de valores. |
| Color de fondo | Color de la celda antes del primer umbral. Vacío = color neutro del tema. |
| Interpolar colores | Entre dos umbrales, el color se mezcla según qué tan cerca está el valor de cada uno. |
| Umbrales | Lista de valor + color para ítems numéricos. Acepta sufijos (`10M`, `1G`). |

Hasta 300 celdas, ordenadas por equipo y nombre de ítem. El texto sobre celdas de color cambia entre blanco y
oscuro para que se lea. Las celdas sin datos dentro del *Max history display period* salen atenuadas con
"Sin datos".

## Cambios

- **1.2.0**: *Redondeado (%)* para ajustar las esquinas de los hexágonos y rectángulos redondeados, y *Espaciado (px)* entre figuras.
- **1.1.0**: etiquetas principal y secundaria como en Honeycomb (Texto con macros o Valor, decimales, unidades y posición, tamaño Auto o Personalizado, negrita, color) e interpolación de colores entre umbrales. Reemplazan las opciones *Etiqueta* y *Mostrar nombre / Mostrar valor* anteriores.
- **1.0.0**: primera versión.

## Licencia

MIT, ver [LICENSE](../LICENSE).
