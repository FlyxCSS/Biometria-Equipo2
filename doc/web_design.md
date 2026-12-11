# Diseño de web

Especificación del Sprint 3, con los adelantos de Sprint 4 indicados en README.

## Diseño del Componente

`index.php` sirve una lista permitida de recursos y páginas; `.htaccess` conserva la base de instalación. `publica` presenta OZORA, packs y formulario de contacto; `acceso` concentra autenticación y recuperación. Los paneles PHP de administrador, organización y jefe montan únicamente sus secciones. `compartido` aporta sesión, formularios, consultas, mapas, estadísticas, exportaciones y asistente.

**Flujo:** vista → LogicaFake → REST → negocio. Sesion guarda token/identidad en sessionStorage; exigirPanel consulta la sesión remota antes de mostrar contenido. conSesion vuelve al acceso en 401. El guardabosques utiliza Android y no recibe un panel web.

**Administrador:** resumen y tarjetas completas de consultas; organizaciones con contacto, pack, estado de la cuenta y acciones alineadas. La etiqueta representa USUARIOS.activo, nunca un campo de ORGANIZACIONES. Borrado definitivo requiere confirmación que enumera datos afectados.

**Organización:** cupo de parque y vinculados separados; jefes propios editables, guardabosques consultables y filtrables; evolución de O₃, mejor/peor calidad y comparación de dos parques. **Jefe:** estadísticas de su único parque sin selector ni pestaña redundante; rutas con pantalla de detalle y volver; trabajadores; inventario con vincular/liberar y última actividad.

**Consultas:** lista izquierda, chat derecho y nueva consulta en dialog modal. Mensaje propio a la derecha comparando id_autor con la cuenta actual; no se deduce propiedad por es_tecnico. Pendiente naranja, respondida amarilla y resuelta verde. Crear o responder no interpreta texto del usuario como HTML. Vinculado azul, disponible verde e inactivo rojo en llaveros.

**Mapas y gráficos:** Leaflet de terceros, atribución, unidad, fechas y leyenda. Concentración suavizada con pesos gaussianos locales, sigma adaptable 35..140 m y corte a tres sigmas; se promedian valores, no se suman por densidad. Los niveles son orientativos. Gráficos SVG con margen para ejes; PDF mediante impresión de la sección y XLSX generado localmente sin fórmulas introducidas por usuarios.

**Diseño:** sidebar y superficie blanca estables; desplazamiento del contenido interno, cuatro esquinas redondeadas, entradas coherentes y búsquedas anchas. Maximización del mapa y asistente con capas compatibles. SVG de SENDA para marca y favicon, con ICO/PNG para compatibilidad. Datos/estado vacío/error se presentan sin inventar medidas.

**Pruebas:** suites de proxy y mapa; pruebas HTTP de recursos y permisos. La inspección visual se registra aparte y no se sustituye por una compilación.

### Tipos y notación

N, Z, R, B y Text representan naturales, enteros, reales, booleanos y texto. [T] es una colección y Nulo indica ausencia. Dato es un valor auxiliar opaco; Datos es una agregación de campos del contrato. Los modelos propios mantienen el nombre de su ficha.

Entorno y Pantalla representan el contexto y la interfaz de la plataforma. Deposito, DepositoLocal y Filas encapsulan la conexión y los resultados de persistencia. Location representa una posición de Android. Resultado, Funcion y los tipos Callback representan funciones de respuesta; BiometricPromptAuthenticationResult es el resultado de la autenticación biométrica. Los tipos opacos no autorizan a mezclar responsabilidades de las capas.

Los diagramas utilizan la disposición vertical de la referencia: atributos junto a la barra, entradas a la izquierda de la operación y salida debajo con `<--`. Una operación sin salida no devuelve un valor. `--x` identifica operaciones estáticas. `-`, `#` y `~` indican miembros privados, protegidos e internos; los demás contratos de operación constituyen la interfaz pública. Las operaciones auxiliares se identifican junto a la barra sin expandir sus firmas. Las sobrecargas públicas conservan sus distintas entradas.

La respuesta lógica de operaciones asíncronas se obtiene mediante callback o promesa en la implementación. No es un valor síncrono ni permite bloquear la interfaz. Los callbacks anónimos pertenecen al flujo que los registra. Leaflet y otras dependencias externas se consumen con su API y licencia, sin rediseñar sus funciones minificadas como clases de SENDA.

### acceso

Implementación: [src/web/acceso/acceso.js](../src/web/acceso/acceso.js).

```text
                 -------- acceso --------
                 |
                 |
                 |
usuario: Datos --> entrarEnPanel() -->
      Dato <--
                 |
                 |
evento: Dato --> iniciarSesion() -->
      Dato <--
                 |
                 |
evento: Dato --> solicitarRecuperacion() -->
      Dato <--
                 |
                 |
token: Text, evento: Dato --> restablecerContrasena() -->
      Dato <--
                 |
                 |
evento: Dato --> cambiarContrasenaInicial() -->
      Dato <--
                 |
                 |
rol: Text --> mostrarContrasenaEstablecida() -->
                 |
                 --------------------------------------
```

### index

Implementación: [src/web/index.php](../src/web/index.php).

```text
                 -------- index --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### inicio

Implementación: [src/web/panel/admin/inicio.js](../src/web/panel/admin/inicio.js).

```text
                 -------- inicio --------
                 |
                 |
                 |
                 cargar() -->
      Dato <--
                 |
                 |
                 mostrar() -->
                 |
                 |
org=null: Dato (opcional) --> editar() -->
                 |
                 |
                 consultas() -->
      Dato <--
                 |
                 --------------------------------------
```

### llaveros

Implementación: [src/web/panel/admin/llaveros/llaveros.js](../src/web/panel/admin/llaveros/llaveros.js).

```text
                 -------- llaveros --------
                 |
                 |
                 |
select: Dato, filas: [Datos], clave: Text, vacia: Dato --> opciones() -->
                 |
                 |
                 actualizarSelectores() -->
                 |
                 |
                 prepararAlta() -->
                 |
                 |
                 cupo() -->
                 |
                 |
                 iniciar() -->
                 |
                 |
                 mostrar() -->
                 |
                 --------------------------------------
```

### organizaciones

Implementación: [src/web/panel/admin/organizaciones/organizaciones.js](../src/web/panel/admin/organizaciones/organizaciones.js).

```text
                 -------- organizaciones --------
                 |
                 |
                 |
                 iniciar() -->
                 |
                 |
                 mostrar() -->
                 |
                 --------------------------------------
```

### panel

Implementación: [src/web/panel/admin/panel.php](../src/web/panel/admin/panel.php).

```text
                 -------- panel --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### asistente

Implementación: [src/web/panel/compartido/asistente/asistente.js](../src/web/panel/compartido/asistente/asistente.js).

```text
                 -------- asistente --------
                 |
                 |
                 |
usuario: Datos --> montar() -->
                 |
                 |
abrir: Dato --> alternar() -->
                 |
                 |
contenedor: Dato, texto: Text --> conFormato() -->
                 | - enLinea: operación auxiliar privada
                 |
                 |
tipo: Text, texto = '': Dato (opcional), extra = {}: Dato (opcional) --> burbuja() -->
      Dato <--
                 |
                 |
evento: Dato --> preguntar() -->
      Dato <--
                 |
                 --------------------------------------
```

### cabecera

Implementación: [src/web/panel/compartido/cabecera.php](../src/web/panel/compartido/cabecera.php).

```text
                 -------- cabecera --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### comun

Implementación: [src/web/panel/compartido/comun.js](../src/web/panel/compartido/comun.js).

```text
                 -------- comun --------
                 |
                 |
                 |
ruta: Text --> url() -->
      Dato <--
                 |
                 |
id: Z --> elemento() -->
      Dato <--
                 |
                 |
texto: Text, error = false: Dato (opcional), destino = 'mensaje': Dato (opcional) --> mensaje() -->
                 |
                 |
texto: Text, clase = '': Dato (opcional) --> parrafo() -->
      Dato <--
                 |
                 |
valor: R, correo: Text --> problemaContrasena() -->
      Dato <--
                 |
                 |
contenedor = document: Dato (opcional) --> ocultarContrasenas() -->
                 |
                 |
evento: Dato, operacion: Dato --> ejecutarFormulario() -->
      Dato <--
                 |
                 |
evento: Dato --> alternarContrasena() -->
                 |
                 |
                 prepararFormularios() -->
                 |
                 |
texto: Text, accion: Funcion, clase='secundario': Dato (opcional) --> botonPanel() -->
      Dato <--
                 |
                 |
valores: Dato --> filaPanel() -->
      Dato <--
                 |
                 |
titulo: Dato, texto: Text, accion: Funcion --> confirmarPanel() -->
      Dato <--
                 |
                 |
titulo: Dato, campos: Datos, guardar: Dato, inicial={}: Dato (opcional), descripcion='': Dato (opcional), enviarTexto='Guardar': Dato (opcional) --> formularioPanel() -->
      Dato <--
                 |
                 |
consulta: Text, texto: Text --> coincidePanel() -->
      Dato <--
                 | - normalizar: operación auxiliar privada
                 |
                 --------------------------------------
```

### EstadisticasPanel

Implementación: [src/web/panel/compartido/estadisticas.js](../src/web/panel/compartido/estadisticas.js).

```text
                 -------- EstadisticasPanel --------
                 |
                 |
                 |
destino: Dato, parques: [Datos], comparar=false: Dato (opcional) --> constructor() -->
      EstadisticasPanel <--
                 |
                 |
                 cargar() -->
      Dato <--
                 |
                 |
                 excel() -->
                 |
                 --------------------------------------
```

### estadisticas

Implementación: [src/web/panel/compartido/estadisticas.js](../src/web/panel/compartido/estadisticas.js).

```text
                 -------- estadisticas --------
                 |
                 |
                 |
destino: Dato, valor: R, periodo='': Dato (opcional) --> dibujarCalidadPanel() -->
                 |
                 |
destino: Dato, serie: Dato, unidad='ppb': Dato (opcional), barras=false: Dato (opcional), escala=null: Dato (opcional) --> dibujarGraficoPanel() -->
      Dato <--
                 | - crear: operación auxiliar privada
                 | - x: operación auxiliar privada
                 | - y: operación auxiliar privada
                 |
                 |
mapa: Dato, contenedor: Dato --> controlAmpliarPanel() -->
      Dato <--
                 |
                 --------------------------------------
```

### exportaciones

Implementación: [src/web/panel/compartido/exportaciones.js](../src/web/panel/compartido/exportaciones.js).

```text
                 -------- exportaciones --------
                 |
                 |
                 |
filas: [Datos], nombre: Text --> descargarExcelPanel() -->
      Dato <--
                 | - xml: operación auxiliar privada
                 | - celda: operación auxiliar privada
                 |
                 |
archivos: Dato --> crearZipPanel() -->
      Dato <--
                 | - cabecera: operación auxiliar privada
                 | - crc: operación auxiliar privada
                 |
                 --------------------------------------
```

### mapa

Implementación: [src/web/panel/compartido/mediciones/mapa.php](../src/web/panel/compartido/mediciones/mapa.php).

```text
                 -------- mapa --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### MapaMediciones

Implementación: [src/web/panel/compartido/mediciones/mediciones.js](../src/web/panel/compartido/mediciones/mediciones.js).

```text
                 -------- MapaMediciones --------
                 |
                 |
                 |
contenedor: Dato --> constructor() -->
      MapaMediciones <--
                 |
                 |
                 destruir() -->
                 |
                 |
puntos: [Datos], tipo='O3': Dato (opcional), calor=false: Dato (opcional) --> dibujar() -->
      Dato <--
                 | - #dibujarMarcadores: operación auxiliar privada
                 | - #color: operación auxiliar privada
                 | - #interpolar: operación auxiliar privada
                 |
                 --------------------------------------
```

### mediciones

Implementación: [src/web/panel/compartido/mediciones/mediciones.js](../src/web/panel/compartido/mediciones/mediciones.js).

```text
                 -------- mediciones --------
                 |
                 |
                 |
valores: Dato --> filaTabla() -->
      Dato <--
                 |
                 |
ppb: R --> colorOzono() -->
      Dato <--
                 |
                 |
valor: R --> nivelOzono() -->
      Dato <--
                 |
                 |
x: Dato, y: Dato, puntos: [Datos], sigma: R --> estimarMancha() -->
      Dato <--
                 |
                 |
contenedor: Dato, datos: Datos, tipo: Text, filtros={}: Dato (opcional) --> actualizarResumenAmbiental() -->
                 | - fechaVisible: operación auxiliar privada
                 |
                 |
                 fechaLocalMapa() -->
      Dato <--
                 |
                 |
                 fechaInicioMapa() -->
      Dato <--
                 |
                 --------------------------------------
```

### sesion

Implementación: [src/web/panel/compartido/navegacion/sesion.js](../src/web/panel/compartido/navegacion/sesion.js).

```text
                 -------- sesion --------
                 |
                 |
                 |
                 leer() -->
      Dato <--
                 |
                 |
token: Text, usuario: Datos --> guardar() -->
                 |
                 |
                 borrar() -->
                 |
                 |
                 token() -->
      Dato <--
                 |
                 |
                 usuario() -->
      Dato <--
                 |
                 |
texto: Text --> avisar() -->
                 |
                 |
                 tomarAviso() -->
      Dato <--
                 |
                 |
texto = '': Dato (opcional) --> irAlAcceso() -->
                 |
                 |
operacion: Dato --> conSesion() -->
      Dato <--
                 |
                 |
rolesPermitidos: Dato --> exigirPanel() -->
      Dato <--
                 |
                 |
usuario: Datos, ceja: Dato --> prepararCabecera() -->
                 |
                 |
                 cerrarSesion() -->
      Dato <--
                 |
                 --------------------------------------
```

### sidebar

Implementación: [src/web/panel/compartido/navegacion/sidebar.php](../src/web/panel/compartido/navegacion/sidebar.php).

```text
                 -------- sidebar --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### soporte

Implementación: [src/web/panel/compartido/soporte/soporte.js](../src/web/panel/compartido/soporte/soporte.js).

```text
                 -------- soporte --------
                 |
                 |
                 |
contenedor: Dato, tecnico: Dato --> montar() -->
      Dato <--
                 |
                 |
iso: Dato --> fechaCorta() -->
      Dato <--
                 |
                 |
estado: Text --> chipEstado() -->
      Dato <--
                 |
                 |
                 cargar() -->
      Dato <--
                 |
                 |
id: Z --> abrir() -->
      Dato <--
                 |
                 |
hilo: Dato --> formularioRespuesta() -->
      Dato <--
                 |
                 |
evento: Dato --> crearConsulta() -->
      Dato <--
                 |
                 --------------------------------------
```

### inicio

Implementación: [src/web/panel/jefe-parque/inicio.js](../src/web/panel/jefe-parque/inicio.js).

```text
                 -------- inicio --------
                 |
                 |
                 |
unidad: Dato --> unidadParque() -->
      Dato <--
                 |
                 |
valor: R, unidad: Dato --> valorParque() -->
      Dato <--
                 |
                 |
clave: Text, valor: R, nota = '': Dato (opcional) --> metricaParque() -->
                 |
                 |
texto: Text, estilo = '': Dato (opcional) --> chapaParque() -->
      Dato <--
                 |
                 |
texto: Text, accion: Funcion --> accionParque() -->
      Dato <--
                 |
                 |
titulo: Dato, contenido: Dato, etiqueta = 'Aceptar': Dato (opcional), confirmar = null: Dato (opcional) --> dialogoParque() -->
                 |
                 |
                 cargarEquipoParque() -->
      Dato <--
                 |
                 --------------------------------------
```

### llaveros

Implementación: [src/web/panel/jefe-parque/llaveros/llaveros.js](../src/web/panel/jefe-parque/llaveros/llaveros.js).

```text
                 -------- llaveros --------
                 |
                 |
                 |
usuario: Datos, equipo: Dato --> iniciar() -->
      Dato <--
                 |
                 |
                 cargar() -->
      Dato <--
                 |
                 |
                 mostrar() -->
                 |
                 |
sensor: Dato, llave: Dato --> liberar() -->
                 |
                 |
sensor: Dato, llave: Dato --> asignar() -->
      Dato <--
                 |
                 --------------------------------------
```

### mediciones

Implementación: [src/web/panel/jefe-parque/mediciones/mediciones.js](../src/web/panel/jefe-parque/mediciones/mediciones.js).

```text
                 -------- mediciones --------
                 |
                 |
                 |
                 iniciar() -->
                 |
                 |
filtros: Dato --> consultar() -->
      Dato <--
                 |
                 |
                 cargarInicio() -->
      Dato <--
                 |
                 |
                 aplicarFiltro() -->
      Dato <--
                 |
                 |
pagina: Z --> cargar() -->
      Dato <--
                 |
                 |
datos: Datos, tipo: Text --> mostrarMapa() -->
                 |
                 |
datos: Datos, tipo: Text --> mostrarHistorial() -->
                 |
                 --------------------------------------
```

### panel

Implementación: [src/web/panel/jefe-parque/panel.php](../src/web/panel/jefe-parque/panel.php).

```text
                 -------- panel --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### rutas

Implementación: [src/web/panel/jefe-parque/rutas/rutas.js](../src/web/panel/jefe-parque/rutas/rutas.js).

```text
                 -------- rutas --------
                 |
                 |
                 |
                 iniciar() -->
                 |
                 |
pagina=1: Dato (opcional) --> cargar() -->
      Dato <--
                 |
                 |
id: Z --> ver() -->
      Dato <--
                 |
                 |
                 grafico() -->
                 |
                 --------------------------------------
```

### trabajadores

Implementación: [src/web/panel/jefe-parque/trabajadores/trabajadores.js](../src/web/panel/jefe-parque/trabajadores/trabajadores.js).

```text
                 -------- trabajadores --------
                 |
                 |
                 |
                 iniciar() -->
                 |
                 |
trabajadores = TrabajadoresParque.trabajadores: Dato (opcional) --> mostrar() -->
                 |
                 |
evento: Dato --> registrar() -->
      Dato <--
                 | - impedirCierre: operación auxiliar privada
                 |
                 |
persona: Dato --> desactivar() -->
                 |
                 --------------------------------------
```

### inicio

Implementación: [src/web/panel/organizacion/inicio.js](../src/web/panel/organizacion/inicio.js).

```text
                 -------- inicio --------
                 |
                 |
                 |
                 cargar() -->
      Dato <--
                 |
                 |
                 mostrar() -->
      Dato <--
                 |
                 |
p=null: Dato (opcional) --> editarParque() -->
                 |
                 |
j=null: Dato (opcional) --> editarJefe() -->
                 |
                 |
                 inicio() -->
      Dato <--
                 |
                 --------------------------------------
```

### comparacion

Implementación: [src/web/panel/organizacion/mediciones/comparacion.js](../src/web/panel/organizacion/mediciones/comparacion.js).

```text
                 -------- comparacion --------
                 |
                 |
                 |
parques: [Datos] --> montarComparacion() -->
      Dato <--
                 | - representar: operación auxiliar privada
                 |
                 |
destino: Dato, serie: Dato, maximo }: Dato, formato: Dato --> dibujarSerieOrganizacion() -->
      Dato <--
                 | - crear: operación auxiliar privada
                 | - dia: operación auxiliar privada
                 |
                 --------------------------------------
```

### panel

Implementación: [src/web/panel/organizacion/panel.php](../src/web/panel/organizacion/panel.php).

```text
                 -------- panel --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### contacto

Implementación: [src/web/publica/contacto.js](../src/web/publica/contacto.js).

```text
                 -------- contacto --------
                 |
                 |
                 |
cupo: Z --> lineaPack() -->
      Dato <--
                 |
                 |
cupo: Z --> elegirPack() -->
      Dato <--
                 |
                 |
evento: Dato --> solicitarInformacion() -->
      Dato <--
                 |
                 --------------------------------------
```

### producto

Implementación: [src/web/publica/producto.js](../src/web/publica/producto.js).

```text
                 -------- producto --------
                 |
                 |
                 |
elemento: Dato --> animarContador() -->
                 | - paso: operación auxiliar privada
                 |
                 |
indice: Z --> activarPaso() -->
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
pestana: Dato, enfocar: Dato --> seleccionarPestana() -->
                 |
                 --------------------------------------
```

### VisorLlavero

Implementación: [src/web/publica/visor-3d.js](../src/web/publica/visor-3d.js).

```text
                 -------- VisorLlavero --------
                 |
                 |
                 |
contenedor: Dato --> constructor() -->
      VisorLlavero <--
                 |
                 |
                 iniciar() -->
      Dato <--
                 |
                 |
                 compilar() -->
      Dato <--
                 |
                 |
gltf: Dato, binario: Dato --> cargarEscena() -->
                 |
                 |
indiceNodo: Dato, padre: Dato --> recorrer() -->
                 |
                 |
tipo: Text, datos: Datos --> bufer() -->
      Dato <--
                 |
                 |
                 instalarEventos() -->
                 |
                 |
                 soltar() -->
                 |
                 |
                 redimensionar() -->
                 |
                 |
abrir = this.tapaObjetivo === 0: Dato (opcional) --> alternarTapa() -->
      Dato <--
                 |
                 |
tiempo: Z --> dibujar() -->
                 |
                 --------------------------------------
```

### visor-3d

Implementación: [src/web/publica/visor-3d.js](../src/web/publica/visor-3d.js).

```text
                 -------- visor-3d --------
                 |
                 |
                 |
                 identidad() -->
      Dato <--
                 |
                 |
a: Dato, b: Dato --> multiplicar() -->
      Dato <--
                 |
                 |
fov: Dato, aspecto: Dato, cerca: Dato, lejos: Dato --> perspectiva() -->
      Dato <--
                 |
                 |
ojo: Dato, centro: Dato --> mirar() -->
      Dato <--
                 | - resta: operación auxiliar privada
                 | - norm: operación auxiliar privada
                 | - cruz: operación auxiliar privada
                 | - punto: operación auxiliar privada
                 |
                 |
t = [0, 0, 0]: Dato, 1]: Dato, 1]: Dato (opcional) --> trs() -->
      Dato <--
                 |
                 |
x: Dato, y: Dato, z: Dato --> traslacion() -->
      Dato <--
                 |
                 |
datos: Datos --> leerGlb() -->
      Dato <--
                 |
                 |
gltf: Dato, binario: Dato, indice: Z --> accesor() -->
      Dato <--
                 |
                 --------------------------------------
```

### Recursos y archivos de soporte

- [`src/web/.htaccess`](../src/web/.htaccess).
- [`src/web/acceso/cambiar-contrasena-inicial.html`](../src/web/acceso/cambiar-contrasena-inicial.html).
- [`src/web/acceso/iniciar-sesion.html`](../src/web/acceso/iniciar-sesion.html).
- [`src/web/acceso/recuperar-contrasena.html`](../src/web/acceso/recuperar-contrasena.html).
- [`src/web/assets/admin-inicio-imgbuilding2.svg`](../src/web/assets/admin-inicio-imgbuilding2.svg).
- [`src/web/assets/admin-inicio-imggroup.svg`](../src/web/assets/admin-inicio-imggroup.svg).
- [`src/web/assets/admin-inicio-imggroup1.svg`](../src/web/assets/admin-inicio-imggroup1.svg).
- [`src/web/assets/admin-inicio-imghousechimney22.svg`](../src/web/assets/admin-inicio-imghousechimney22.svg).
- [`src/web/assets/admin-inicio-imguser3.svg`](../src/web/assets/admin-inicio-imguser3.svg).
- [`src/web/assets/admin-llaveros-imgbuilding2.svg`](../src/web/assets/admin-llaveros-imgbuilding2.svg).
- [`src/web/assets/admin-llaveros-imggroup.svg`](../src/web/assets/admin-llaveros-imggroup.svg).
- [`src/web/assets/admin-llaveros-imggroup1.svg`](../src/web/assets/admin-llaveros-imggroup1.svg).
- [`src/web/assets/admin-llaveros-imghousechimney22.svg`](../src/web/assets/admin-llaveros-imghousechimney22.svg).
- [`src/web/assets/admin-llaveros-imguser3.svg`](../src/web/assets/admin-llaveros-imguser3.svg).
- [`src/web/assets/admin-organizaciones-imgbuilding2.svg`](../src/web/assets/admin-organizaciones-imgbuilding2.svg).
- [`src/web/assets/admin-organizaciones-imggroup.svg`](../src/web/assets/admin-organizaciones-imggroup.svg).
- [`src/web/assets/admin-organizaciones-imggroup1.svg`](../src/web/assets/admin-organizaciones-imggroup1.svg).
- [`src/web/assets/admin-organizaciones-imghousechimney22.svg`](../src/web/assets/admin-organizaciones-imghousechimney22.svg).
- [`src/web/assets/admin-organizaciones-imguser3.svg`](../src/web/assets/admin-organizaciones-imguser3.svg).
- [`src/web/assets/apple-touch-icon-ozora.png`](../src/web/assets/apple-touch-icon-ozora.png).
- [`src/web/assets/apple-touch-icon-senda.png`](../src/web/assets/apple-touch-icon-senda.png).
- [`src/web/assets/bosque.png`](../src/web/assets/bosque.png).
- [`src/web/assets/favicon-ozora.ico`](../src/web/assets/favicon-ozora.ico).
- [`src/web/assets/favicon-ozora.svg`](../src/web/assets/favicon-ozora.svg).
- [`src/web/assets/favicon-senda.ico`](../src/web/assets/favicon-senda.ico).
- [`src/web/assets/favicon-senda.svg`](../src/web/assets/favicon-senda.svg).
- [`src/web/assets/fonts/manrope-OFL.txt`](../src/web/assets/fonts/manrope-OFL.txt).
- [`src/web/assets/fonts/manrope.ttf`](../src/web/assets/fonts/manrope.ttf).
- [`src/web/assets/fonts/sora-OFL.txt`](../src/web/assets/fonts/sora-OFL.txt).
- [`src/web/assets/fonts/sora.ttf`](../src/web/assets/fonts/sora.ttf).
- [`src/web/assets/grafica-area.svg`](../src/web/assets/grafica-area.svg).
- [`src/web/assets/grafica-linea.svg`](../src/web/assets/grafica-linea.svg).
- [`src/web/assets/grafica-rejilla.svg`](../src/web/assets/grafica-rejilla.svg).
- [`src/web/assets/halo.svg`](../src/web/assets/halo.svg).
- [`src/web/assets/llavero-senda-rev07.glb`](../src/web/assets/llavero-senda-rev07.glb).
- [`src/web/assets/mapa-ejemplo.svg`](../src/web/assets/mapa-ejemplo.svg).
- [`src/web/assets/ozora-app.jpg`](../src/web/assets/ozora-app.jpg).
- [`src/web/assets/ozora-bosque.jpg`](../src/web/assets/ozora-bosque.jpg).
- [`src/web/assets/ozora-correo-cabecera.jpg`](../src/web/assets/ozora-correo-cabecera.jpg).
- [`src/web/assets/ozora-correo.png`](../src/web/assets/ozora-correo.png).
- [`src/web/assets/ozora-llavero.jpg`](../src/web/assets/ozora-llavero.jpg).
- [`src/web/assets/ozora-login.png`](../src/web/assets/ozora-login.png).
- [`src/web/assets/ozora-montana.jpg`](../src/web/assets/ozora-montana.jpg).
- [`src/web/assets/ozora-web.jpg`](../src/web/assets/ozora-web.jpg).
- [`src/web/assets/ozora.svg`](../src/web/assets/ozora.svg).
- [`src/web/assets/senda.svg`](../src/web/assets/senda.svg).
- [`src/web/assets/sensor-anilla.svg`](../src/web/assets/sensor-anilla.svg).
- [`src/web/assets/sensor-ble.svg`](../src/web/assets/sensor-ble.svg).
- [`src/web/assets/sensor-cuerpo.svg`](../src/web/assets/sensor-cuerpo.svg).
- [`src/web/assets/sensor-pantalla.svg`](../src/web/assets/sensor-pantalla.svg).
- [`src/web/assets/texto-senda-blanco.svg`](../src/web/assets/texto-senda-blanco.svg).
- [`src/web/assets/usuario.svg`](../src/web/assets/usuario.svg).
- [`src/web/panel/admin/README.md`](../src/web/panel/admin/README.md).
- [`src/web/panel/admin/admin.css`](../src/web/panel/admin/admin.css).
- [`src/web/panel/admin/inicio.html`](../src/web/panel/admin/inicio.html).
- [`src/web/panel/admin/llaveros/README.md`](../src/web/panel/admin/llaveros/README.md).
- [`src/web/panel/admin/organizaciones/README.md`](../src/web/panel/admin/organizaciones/README.md).
- [`src/web/panel/admin/soporte/README.md`](../src/web/panel/admin/soporte/README.md).
- [`src/web/panel/compartido/estilos.css`](../src/web/panel/compartido/estilos.css).
- [`src/web/panel/compartido/estructura.css`](../src/web/panel/compartido/estructura.css).
- [`src/web/panel/compartido/mediciones/mapa.css`](../src/web/panel/compartido/mediciones/mapa.css).
- [`src/web/panel/compartido/panel.css`](../src/web/panel/compartido/panel.css).
- [`src/web/panel/jefe-parque/panel.css`](../src/web/panel/jefe-parque/panel.css).
- [`src/web/panel/organizacion/jefes-parque/README.md`](../src/web/panel/organizacion/jefes-parque/README.md).
- [`src/web/panel/organizacion/llaveros/README.md`](../src/web/panel/organizacion/llaveros/README.md).
- [`src/web/panel/organizacion/mediciones/README.md`](../src/web/panel/organizacion/mediciones/README.md).
- [`src/web/panel/organizacion/panel.css`](../src/web/panel/organizacion/panel.css).
- [`src/web/panel/organizacion/parques/README.md`](../src/web/panel/organizacion/parques/README.md).
- [`src/web/publica/contacto.html`](../src/web/publica/contacto.html).
- [`src/web/publica/index.html`](../src/web/publica/index.html).
- [`src/web/publica/producto.css`](../src/web/publica/producto.css).
- [`src/web/publica/producto.html`](../src/web/publica/producto.html).
- [`src/web/publica/publica.css`](../src/web/publica/publica.css).

## Aclaraciones del Diseño

Los contratos de clase se interpretan con las invariantes del componente descritas al comienzo. Los auxiliares privados se mantienen encapsulados; los callbacks y adaptadores de plataforma completan los flujos públicos. Los nombres de tipos de plataforma se mantienen para enlazar adaptadores sin inventar entidades. Las bibliotecas externas se consumen mediante su API pública.

Los ejemplos de Sprint 0 aportan la estructura documental; no sustituyen las firmas ni las reglas actuales del Sprint 3. La implementación remota del sprint anterior se contrasta con los archivos actuales, excluyendo inventarios de funciones minificadas de terceros.

## Reglas Generales

- Lenguaje objetivo: PHP, HTML, CSS y JavaScript.
- Ubicación de implementación: `src/web/`.
- Mantener la separación de responsabilidades y los contratos entre carpetas. Helpers privados mínimos; no ampliar la API pública sin modificar antes este diseño.
- Conservar cabeceras, autoría y contratos de entradas, salida y descripción. No modificar código de terceros para imponer documentación propia.
- No exponer estado privado en pruebas ni introducir credenciales, cuentas maestras, coordenadas personales o respuestas de éxito ficticias.
- Documentar el propietario del estado mutable: hilo de UI, ejecutor de captura/cola, petición HTTP o transacción de persistencia. No declarar seguridad entre hilos sin el mecanismo que la garantiza.
- Probar comportamiento público, errores, límites y aislamiento. Informar por separado compilación, pruebas ejecutadas, omitidas y ensayos físicos pendientes.
- Diferenciar HU del Sprint 3 de adelantos HU-06, HU-08, HU-12 y HU-13 del Sprint 4 según README. No convertir planes de suscripción o carcasa en funcionalidades existentes.

### Referencias

- [Prompt de generación SDD](prompts/web_prompt.md).
- [README y validación](../README.md).
- [Formato de referencia del Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc).
- [Diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc).
