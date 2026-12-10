# Diseño de web

## Diseño del Componente

Interfaz pública OZORA y panel SENDA. Las pantallas invocan exclusivamente el proxy de negocio, representan datos y validan formularios; no implementan reglas de autorización ni acceso a la base.

### Pantallas y contrato visual

Portada pública OZORA con información del proyecto y formulario de contacto. Acceso por correo/contraseña; recuperación por enlace de un solo uso y cambio de contraseña inicial. Panel de responsable con última lectura O3 del parque y alta de trabajadores. La temperatura se persiste pero el indicador existente de última lectura mantiene O3 y ppb.

Los controles invocan LogicaFake; no realizan fetch directo. Formularios presentan errores públicos sin revelar existencia de cuentas en recuperación. El controlador index.php sirve únicamente recursos permitidos desde la copia privada.

### Estructura por perfiles (04/12/2026)

```text
src/web/
├── index.php, .htaccess        Rutas: /, /acceso, /acceso/recuperar-contrasena, /acceso/cambiar-contrasena-inicial,
│                               /panel/admin, /panel/organizacion, /panel/jefe-parque; .js/.css solo de estas carpetas
├── publica/                    index.html, publica.css, publica.js
├── acceso/                     iniciar-sesion.html, recuperar-contrasena.html, cambiar-contrasena-inicial.html, acceso.js
├── panel/
│   ├── admin/                  inicio.html/js (bandeja de soporte); organizaciones/, llaveros/, soporte/ con README
│   ├── organizacion/           inicio.html/js (soporte); parques/, jefes-parque/, llaveros/, mediciones/ con README
│   ├── jefe-parque/            inicio.html/js; mediciones/, trabajadores/, llaveros/ con su JS
│   └── compartido/             comun.js, estilos.css, navegacion/sesion.js, mediciones/, soporte/, asistente/
├── assets/                     Imágenes, iconos y fuentes
└── vendor/leaflet/             Mapas
```

- **Sesión entre páginas**: el token se guarda en `sessionStorage` (`navegacion/sesion.js`); se borra al cerrar la pestaña o la sesión. Cada panel llama a `exigirPanel(roles)`, que valida la sesión con el servidor y redirige si el rol no corresponde (técnico → `/panel/admin`, organización → `/panel/organizacion`, jefe → `/panel/jefe-parque`). El trabajador usa la app Android: al entrar en la web se le indica y se cierra la sesión.
- **Enlaces de los correos**: siguen llegando a `/acceso#token=…`; la página de inicio de sesión los pasa a `/acceso/recuperar-contrasena`, que quita el token de la barra de direcciones.
- **Piezas compartidas**: el soporte (`compartido/soporte`) y el asistente (`compartido/asistente`) se montan en cada panel con `Soporte.montar(contenedor, esTecnico)` y `Asistente.montar(usuario)`.

### app (histórico)

Antes del 04/12/2026 toda la web privada estaba en `src/web/acceso.html` y `src/web/js/app.js`; su lógica se ha repartido en `acceso/acceso.js` y los módulos de `panel/`. El diagrama siguiente describe las funciones originales.

```text
                 -------- app --------
                 |
                 |
                 |
id: Dato --> elemento() -->
      Dato <--
                 |
                 |
texto: Text, error: Dato, destino: Dato --> mensaje() -->
      Dato <--
                 |
                 |
seccion: Dato --> mostrar() -->
      Dato <--
                 |
                 |
contenedor: Dato --> ocultarContrasenas() -->
      Dato <--
                 |
                 |
operacion: Dato --> conSesion() -->
      Dato <--
                 |
                 |
evento: Dato, operacion: Dato --> ejecutarFormulario() -->
      Dato <--
                 |
                 |
texto: Text, clase: Dato --> parrafo() -->
      Dato <--
                 |
                 |
                 actualizarLectura() -->
      Dato <--
                 |
                 |
evento: Dato --> iniciarSesion() -->
      Dato <--
                 |
                 |
evento: Dato --> registrarTrabajador() -->
      Dato <--
                 |
                 |
evento: Dato --> solicitarRecuperacion() -->
      Dato <--
                 |
                 |
evento: Dato --> restablecerContrasena() -->
      Dato <--
                 |
                 |
evento: Dato --> cambiarContrasenaInicial() -->
      Dato <--
                 |
                 |
                 cerrarSesion() -->
      Dato <--
                 |
                 |
                 abrirRecuperacion() -->
      Dato <--
                 |
                 |
                 volverAcceso() -->
      Dato <--
                 |
                 |
evento: Dato --> alternarContrasena() -->
      Dato <--
                 |
                 |
                 prepararVisibilidadContrasenas() -->
      Dato <--
                 |
                 |
                 prepararAvisosFormularios() -->
      Dato <--
                 |
                 --------------------------------------
```

### publica

Implementación: [src/web/publica/publica.js](../src/web/publica/publica.js).

```text
                 -------- publica --------
                 |
                 |
                 |
evento: Dato --> solicitarInformacion() -->
      Dato <--
                 |
                 --------------------------------------
```

### Diccionario de tipos auxiliares

Dato = Text | Z | R | B | Nulo | [Dato]. Datos = [(clave:Text, valor:Dato)]. Los tipos de dominio detallados en el contrato conservan esa estructura.

- HTML5: abstracción de la entidad o resultado homónimo; su estado y operaciones se detallan en la ficha correspondiente.

## Aclaraciones del Diseño

- Se describe el código actual del Sprint 2; el ejemplo del Sprint 0 se usa para notación, no para copiar comportamientos obsoletos.
- N, Z, R, B y Text son naturales, enteros, reales, booleanos y texto. [T] es una colección; Nulo indica ausencia.
- Los tipos de plataforma citados en las fichas se consideran adaptadores opacos; no autorizan dependencias entre capas.
- Las operaciones auxiliares y callbacks completos se trazan en [el inventario](materiales/informes/revision-funciones.md).

## Reglas Generales

- Lenguaje objetivo: HTML5, CSS, JavaScript y PHP.
- Cada función o método lleva diseño lógico y descripción en un bloque delimitado por líneas discontinuas.
- + representa interfaz pública y - implementación privada; --> muta o produce efectos, <-- consulta, --x operación estática.
- Código legible, responsabilidad única y auxiliares privados mínimos. No inventar getters ni nuevas operaciones públicas.
- Proteger el estado mutable por confinamiento, transacciones o sincronización explícita según el componente.
- Generar y ejecutar pruebas automatizadas de operaciones críticas, errores, límites, aislamiento y concurrencia cuando el entorno lo permita. No acceder a campos privados para afirmar resultados.
- No introducir secretos, autenticación maestra, respuestas ficticias de éxito, commits ni despliegues automáticos.

## Paneles reorganizados y verificación del 09/12/2026

Este apartado describe la implementación actual y sustituye las distribuciones anteriores de los paneles. Se ha aplicado tanto al repositorio local como al código privado de Plesk (`senda_s2_privado/src`). No se ha hecho commit, push ni merge.

### Estructura común

- Fondo verde, panel principal claro con bordes redondeados y sidebar compartido en `navegacion/sidebar.php`.
- Logo blanco vectorial `assets/texto-senda-blanco.svg` y avatar `assets/usuario.svg`. Autores: todo el equipo.
- Navegación con iconos, hover y sección actual sin enlace para impedir recargas. Nombre y rol sobre el botón inferior de cerrar sesión.
- `estructura.css` reúne la composición y las adaptaciones de anchura; `comun.js` ofrece formularios, confirmaciones y un único toast temporal. En acceso, el toast aparece dentro de la tarjeta.
- Las altas de organización, jefe y trabajador generan un enlace de un uso por correo. No admiten contraseña inicial. Al establecerla se muestra confirmación persistente; para trabajadores se indica que el acceso corresponde a la app Android.

### Administración

Inicio con pendientes, últimas consultas y organizaciones ordenadas; Organizaciones con contadores, búsqueda, alta, edición y confirmación de baja; Consultas con estados pendiente/respondida/resuelta y búsqueda de organización con sugerencias. La baja de organización revoca accesos y la retira del listado conservando su histórico.

### Organización

Inicio con parques, recursos contratados, guardabosques, evolución global, calidad media por parque y barras de la última semana. Parques permite editar nombre, ubicación y cupo entero. Jefes permite editar, reasignar entre parques propios, activar/desactivar y dar de baja. Guardabosques es una consulta de solo lectura con filtros. La distribución se gestiona en Parques y no hay sección separada de Llaveros.

### Estadísticas y mapas

`compartido/estadisticas.js` compone filtros, calidad del aire, gráfico, mapa y exportaciones para organización y jefe. La organización puede comparar dos parques: gráficos arriba y mapas abajo. Por defecto se consultan los últimos tres meses. Ozono y temperatura mantienen su unidad y leyenda; OpenStreetMap es el fondo inicial y Esri una alternativa seleccionable. Los mapas permiten ampliar/minimizar y volver con Escape. Las manchas calculan valores intermedios de muestras próximas; no son nuevas mediciones almacenadas.

La barra utiliza niveles orientativos de O₃ (buena <45, media 45–<75 y mala ≥75 ppb); no representa el ICA oficial. Los valores altos de prueba que ya existen en el servidor siguen influyendo en las medias: no se han borrado ni alterado.

- PDF: abre la impresión de la sección de estadísticas; elegir Guardar como PDF o una impresora PDF. Se ha revisado la vista previa de una página.
- Excel: `exportaciones.js` genera un XLSX real con hasta 25 lecturas recientes del filtro por parque. Se ha descargado desde Plesk y comprobado su ZIP/XML (26 filas: cabecera y 25 lecturas).

### Jefe y recorridos

Inicio muestra la calidad sobre los contadores, mapa y gráfico del parque. Estadísticas sustituye la antigua entrada Mapa de calor. Rutas sustituye Historial; el enlace antiguo redirige a la misma vista de rutas. Trabajadores mantiene la gestión previa, con alta junto al buscador y botones de estado. Llaveros conserva asignar y liberar con validación en servidor.

`business_logic/Recorridos.php` guarda recorridos finalizados en RUTAS y restringe las consultas al parque/organización autorizados. Valida posiciones, tiempos, saltos GPS y reintentos; calcula la distancia sobre segmentos reales. `GestionPaneles.php` concentra las nuevas operaciones administrativas, llamadas desde `ServidorRest.php` y el proxy `LogicaFake.js`.

Android incorpora `network/RouteSync.java`: envía recorridos finalizados de la cuenta y parque actuales, conserva los datos locales y solo marca el envío cuando el servidor confirma. No exporta rutas reconstruidas desde mediciones. La aplicación actualizada se debe instalar para que los recorridos del móvil lleguen a la web; las mediciones antiguas por sí solas no definen una ruta real.

### Verificación y límites

- Plesk: migración aplicada sin borrar registros; tabla RUTAS y campo USUARIOS.eliminado_en creados. Se han publicado los archivos y observado la confirmación de extracción.
- Navegador: acceso real de administrador, organización y jefe; vistas de inicio, tablas, formularios de alta/edición sin guardar cambios, consultas, comparación, mapa ampliado, Escape, cambio a temperatura, descarga Excel y vista previa PDF. Sin errores JavaScript en las páginas revisadas. Búsqueda y contador de llaveros comprobados.
- Pruebas automáticas: ver el resultado final en `tests_design.md`. Se ejecutan sobre MySQL local y buzón de archivos, nunca sobre la base de producción.
- No se han enviado correos a usuarios reales ni probado una alta nueva en producción. Las plantillas, enlaces y reglas de alta se verifican con el buzón local. La entrega SMTP real queda pendiente de una alta autorizada.
- No se ha iniciado emulador ni instalado la app en el Xiaomi. Falta finalizar y sincronizar un recorrido real con el APK actualizado y comprobar después su detalle en la web. El listado publicado muestra correctamente que aún no hay rutas sincronizadas.
- El acceso visual a localhost seguía bloqueado por el permiso del navegador; la revisión visual se ha realizado sobre la web publicada con las cuentas proporcionadas.


### Ajustes UX y revisión de recorridos (09/12/2026)

El marco y sidebar permanecen fijos y solo main desplaza su contenido. Se normalizan títulos, separaciones de 24 px, filtros, tarjetas y posición interior del chat. El mapa de inicio utiliza 420 px sin estirar la tarjeta. El toast de acceso se inserta bajo el botón, con anchura ajustada al texto. PDF y Excel usan rojo y verde con distintivo de documento. Las altas y ediciones de organizaciones solo admiten packs 10/25/50 en interfaz y servidor; los contratos históricos permanecen almacenados.

Criterios consultados: jerarquía, agrupación por proximidad, espacio y consistencia visual de Nielsen Norman Group: https://www.nngroup.com/articles/visual-hierarchy-ux-definition/ y https://www.nngroup.com/articles/consistency-and-standards/.

Se leyó la base SQLite del móvil conectado sin modificarla. Contiene 8 rutas del usuario 8 (Julia, parque 1), reconstruidas desde el servidor y con sensor SIM-U8. No son rutas nuevas capturadas por GPS. Se importó como ejemplo identificable la ruta local 8: 7/12/2026 13:45–14:10 hora española, 51 posiciones, 1776,0466 metros, 51 lecturas O3 y 51 de temperatura. La web muestra el mismo trazado, 25 min, 1,78 km y 102 lecturas totales. No se inventaron coordenadas. Las rutas reales siguen el sincronizador autenticado; los ejemplos reconstruidos no se exportan automáticamente como GPS real.

Publicación confirmada en Plesk. Comprobados marco fijo, mapa, ausencia de errores JS y detalle de Julia. Diez suites correctas tras validar packs; prueba específica de paneles con 40 comprobaciones correctas.


### Paneles e inventario automático, revisión final (09/12/2026)

La calidad de estadísticas se sitúa después de los filtros y antes de exportar. En comparación muestra la media de las medias de los parques con datos y lo indica. Inicio de organización dispone evolución a la izquierda y calidad/resumen por parque a la derecha. Las consultas completas son clicables. El detalle de ruta sustituye el listado y permite volver. El mapa de inicio se amplía al viewport y el chat conserva una capa superior.

El alta de organización crea exactamente el pack 10/25/50 en la misma transacción de cuenta y correo. Los identificadores S-001, S-002… continúan el máximo numérico existente, ignorando los sensores SIM. El inventario sin parque usa id_parque NULL. Al crear/actualizar un parque se distribuyen los primeros dispositivos libres hasta su cupo, bajo bloqueo del contrato y de las filas; se conserva el control del cupo mínimo de inventario asignado. La edición del contrato completa los dispositivos que falten sin eliminar inventario existente. Las organizaciones históricas no se rellenan automáticamente durante la migración. El jefe puede asignar dispositivos activos libres o liberar los asignados, manteniendo las reglas de exclusividad.

Migración 009 aplicada en Plesk, sin borrar datos. Importadas las ocho rutas reconstruidas de Julia del SQLite del teléfono, sin modificarlo; cada importación usa una clave estable para evitar duplicados. Se muestran como ejemplos. Comprobados listado de ocho, detalle con tarjetas/volver, pantalla completa de inicio y calidad comparada (511,46 ppb).


### Consistencia visual, revisión 5

Consultas elimina las cabeceras internas duplicadas en los tres roles; administración reúne búsqueda de organización, estado y actualizar en una fila adaptable. El estado de jefes y guardabosques utiliza las mismas etiquetas verde/roja del jefe. Calidad por parque identifica expresamente mayor y menor calidad del aire. Las cuatro esquinas del panel recuperan el borde redondeado, se separa la tabla del bloque mapa/gráfico y las pestañas de llaveros usan verde oscuro para la seleccionada. Cambios publicados en Plesk; consultas y estados revisados sin errores JavaScript.


## Revisión del 10/12/2026

El contrato de organización representa un cupo (packs 10/25/50), no crea dispositivos al dar de alta la entidad. Crear o ampliar un parque conserva sus llaveros, reutiliza inventario libre propio si lo hay y genera únicamente el déficit. El correlativo global considera códigos S-numéricos tanto del identificador como del BLE, excluye simulados y se serializa con bloqueo transaccional. Las migraciones 010 y 011 eliminan el estado propio de organización y completan los cupos existentes. La 012 normaliza códigos decimales generados por una diferencia de MariaDB; la 011 ya incorpora el cast entero para futuras ejecuciones.

La desactivación afecta a las cuentas de responsable (y revoca sus accesos); reactivar una cuenta sin contraseña vuelve a encolar el enlace de alta. Eliminar una organización borra físicamente sus cuentas, parques, llaveros, mediciones, rutas y consultas asociadas. El diálogo enumera estas consecuencias. Eliminar un jefe borra físicamente su cuenta y sus datos asociados. Estas operaciones se prueban solo con fixtures locales; no se han borrado cuentas reales para comprobarlas.

Consultas: modal de nueva consulta, lista a la izquierda, conversación a la derecha y alineación basada en id_autor frente a la cuenta actual. Pendiente naranja, respondida amarilla y resuelta verde. Inicio de administración utiliza título, estado y metadatos de consulta. Inputs coherentes, búsquedas más anchas, acciones de estado verde oscuro, calidad en chips, margen del gráfico corregido y SVG originales suministrados en sidebar y favicon (también ICO/PNG).

Validación: suites PHP/REST/JS locales, plantillas y transporte de correo aislado, revisión visual en Plesk de los tres roles, popup sin envío real y diálogo de asignación sin modificar trabajadores reales. La entrega de correo en un buzón externo no se verifica enviando mensajes de prueba a usuarios reales.
