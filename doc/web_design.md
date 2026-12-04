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
