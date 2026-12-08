# Acceso directo

[English](README.md) | **Español**

Widget de dashboard para **Zabbix 7.0** que muestra una tarjeta con un **icono o una imagen (logo)** y un
texto. El **enlace es opcional**:

- **Con enlace**, la tarjeta es un botón que abre otro dashboard, una página de Zabbix o una URL externa
  (en la misma pestaña o en una nueva).
- **Sin enlace**, sirve para poner el **logo** de la empresa o del cliente en el dashboard.

![Vista previa, tema claro](docs/preview.png)

![Vista previa, tema oscuro](docs/preview-dark.png)

## Idioma y tema

- Sigue el idioma de cada usuario (**User settings › Profile › Language**): español si lo tiene en español,
  inglés con cualquier otro idioma. Cambia el nombre del widget y el formulario; tus textos se muestran tal cual.
- Los colores por defecto se adaptan al tema claro u oscuro del usuario. Puedes poner una **imagen distinta
  para el tema oscuro** (por ejemplo el logo en blanco).

## Requisitos

- Zabbix 7.0 (frontend con `manifest_version` 2.0). No funciona en 6.0.
- PHP 8.0 o superior (el que ya usa el frontend de Zabbix).

## Instalación

Comandos para un servidor con los paquetes oficiales de Zabbix en RHEL/CentOS, como root. No necesitan `git`.

1. Descarga el repositorio y copia la carpeta del widget:

   ```bash
   # Descarga la última versión del repositorio (rama main) y la descomprime en /tmp
   cd /tmp && curl -L -o zabbix-widgets.tar.gz https://github.com/luistorot001-svg/zabbix-widgets/archive/refs/heads/main.tar.gz
   tar -xzf zabbix-widgets.tar.gz

   # Copia solo este widget a la carpeta de módulos de Zabbix
   cp -r /tmp/zabbix-widgets-main/shortcut_widget /usr/share/zabbix/modules/

   # Deja los archivos con el mismo dueño que el resto del frontend (en paquetes RHEL/CentOS es root)
   chown -R root:root /usr/share/zabbix/modules/shortcut_widget

   # Comprueba que está el manifest.json
   ls -l /usr/share/zabbix/modules/shortcut_widget
   ```

2. En Zabbix: **Administration › General › Modules › Scan directory**.
3. Busca **Shortcut**, márcalo y pulsa **Enable**.
4. En un dashboard: **Edit dashboard › Add widget › Acceso directo**.

No hace falta reiniciar Nginx, PHP-FPM ni el servidor de Zabbix.

## Poner un logo

La forma más simple es subir el logo a Zabbix, sin tocar el servidor:

1. **Administration › General › Images**, en **Type** elige **Background** y pulsa **Create background**.
2. Ponle un nombre (por ejemplo `Logo`), elige el archivo en **Upload** y pulsa **Add**. Usa PNG, JPEG o GIF;
   un PNG con fondo transparente se ve mejor en los dos temas.
3. En el widget: **Mostrar › Imagen de Zabbix** y elige la imagen. Las imágenes tipo *Background* salen primero
   en la lista; también puedes usar los iconos que trae Zabbix.
4. Deja **Texto** vacío y sube **Tamaño (%)** a 80–100 para que el logo llene el widget.
5. Si quieres, desmarca **Show header** en el formulario para quitar la barra con el nombre del widget.

También puedes usar **Imagen por URL** (`https://…` o una ruta del propio Zabbix como `imgs/logo.png`).
Con URL se pueden usar imágenes SVG.

## Configuración

| Campo | Qué hace |
|---|---|
| Mostrar | **Icono**, **Imagen de Zabbix**, **Imagen por URL** o **Solo texto** |
| Icono | Uno de los 20 iconos incluidos (ver la vista previa) |
| Imagen / Imagen para tema oscuro | Imagen de *Administration › General › Images*. La del tema oscuro es opcional |
| URL de la imagen / URL para tema oscuro | Dirección de la imagen. La del tema oscuro es opcional |
| Tamaño (%) | Tamaño del icono o la imagen respecto al widget. Por defecto 40 |
| Texto | Texto principal. Opcional si se muestra una imagen |
| Descripción | Segunda línea, más pequeña. Opcional |
| Disposición | Icono o imagen **arriba del texto** o **a la izquierda** |
| Tamaño del texto (%) | Respecto al alto del widget. Por defecto 16 |
| Enlace | Opcional. Si lo dejas vacío, la tarjeta no es clicable |
| Abrir en pestaña nueva | Solo aparece si hay enlace |
| Colores | Fondo, icono y texto. Vacío = colores del tema |

### Ejemplos de enlace

| Para abrir | Enlace |
|---|---|
| Otro dashboard | `zabbix.php?action=dashboard.view&dashboardid=5` (copia el número de la barra de direcciones al abrir ese dashboard) |
| Problemas | `zabbix.php?action=problem.view` |
| Hosts | `zabbix.php?action=host.view` |
| Un sitio externo | `https://www.ejemplo.com` |

El enlace acepta macros de usuario globales (por ejemplo `{$PORTAL.URL}`), igual que el widget URL de Zabbix.
Si en *Administration › General › Other* está activada la validación de esquemas de URI, solo se aceptan
los esquemas permitidos ahí (por defecto `http`, `https`, `ftp`, `file`, `mailto`, `tel`, `ssh`).

## Desinstalar

1. **Administration › General › Modules**, marca **Shortcut** y pulsa **Disable**.
2. Borra la carpeta: `rm -rf /usr/share/zabbix/modules/shortcut_widget`

## Archivos

| Archivo | Qué es |
|---|---|
| `manifest.json` | Datos del widget, tamaño por defecto y archivos JS/CSS |
| `Widget.php` | Clase del widget, iconos y textos en español/inglés |
| `includes/WidgetForm.php` | Campos del formulario y validación |
| `includes/CWidgetFieldImageSelect.php` | Selector de imágenes de Zabbix |
| `actions/WidgetView.php` | Resuelve el enlace y la imagen |
| `views/widget.edit.php`, `views/widget.edit.js.php` | Formulario de edición |
| `views/widget.view.php` | Arma la tarjeta |
| `assets/js/class.widget.js` | Quita el relleno para que la tarjeta cubra todo el widget |
| `assets/css/widget.css` | Estilos, incluidos los colores del tema oscuro |
