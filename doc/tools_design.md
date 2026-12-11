# Diseño de tools

Especificación del Sprint 3, con los adelantos de Sprint 4 indicados en README.

## Diseño del Componente

gestionar.php está restringido a CLI: instalación en base vacía, migraciones incrementales, cuentas técnicas, envío de correo y operaciones explícitas de administración. No se expone por el router web. Su configuración decide el destino; comprobarla antes de cualquier operación de escritura.

iniciar-local.ps1 inicia herramientas portables locales ya preparadas; no instala ni reemplaza una base. tools/bbdd/index.php es un visor local de solo lectura y no se publica bajo la web. enviar-demo.php prepara/envía datos de demostración según sus argumentos; sembrar-simuladas.php genera lecturas marcadas simulada para cuentas concretas y exige autorización/destino explícitos.

**Entrada:** comando CLI, argumentos y configuración privada. **Salida:** mensajes de operación/código de salida o servidor local. Los scripts de administración no constituyen una prueba de aceptación y no deben mezclarse con los casos automatizados de tests.

**Actualización:** instalar se niega a sobrescribir una base con tablas. actualizar-paneles prepara rutas e inventario y retira estado de organización si existe. Las migraciones de reconciliación se revisan aparte antes de importarlas. Nunca imprimir contraseñas o tokens en informes compartidos.

**Pruebas:** sintaxis PHP/PowerShell y comprobación de rutas privadas en integración. No iniciar automáticamente tareas contra Plesk ni enviar correos reales al revisar esta documentación.

### Tipos y notación

N, Z, R, B y Text representan naturales, enteros, reales, booleanos y texto. [T] es una colección y Nulo indica ausencia. Dato es un valor auxiliar opaco; Datos es una agregación de campos del contrato. Los modelos propios mantienen el nombre de su ficha.

Entorno y Pantalla representan el contexto y la interfaz de la plataforma. Deposito, DepositoLocal y Filas encapsulan la conexión y los resultados de persistencia. Location representa una posición de Android. Resultado, Funcion y los tipos Callback representan funciones de respuesta; BiometricPromptAuthenticationResult es el resultado de la autenticación biométrica. Los tipos opacos no autorizan a mezclar responsabilidades de las capas.

Los diagramas utilizan la disposición vertical de la referencia: atributos junto a la barra, entradas a la izquierda de la operación y salida debajo con `<--`. Una operación sin salida no devuelve un valor. `--x` identifica operaciones estáticas. `-`, `#` y `~` indican miembros privados, protegidos e internos; los demás contratos de operación constituyen la interfaz pública. Las operaciones auxiliares se identifican junto a la barra sin expandir sus firmas. Las sobrecargas públicas conservan sus distintas entradas.

La respuesta lógica de operaciones asíncronas se obtiene mediante callback o promesa en la implementación. No es un valor síncrono ni permite bloquear la interfaz. Los callbacks anónimos pertenecen al flujo que los registra. Leaflet y otras dependencias externas se consumen con su API y licencia, sin rediseñar sus funciones minificadas como clases de SENDA.

### index

Implementación: [src/tools/bbdd/index.php](../src/tools/bbdd/index.php).

```text
                 -------- index --------
                 |
                 |
                 |
valor: Dato --> escapar() -->
      Text <--
                 |
                 --------------------------------------
```

### enviar-demo

Implementación: [src/tools/enviar-demo.php](../src/tools/enviar-demo.php).

```text
                 -------- enviar-demo --------
                 |
                 |
                 |
ruta: Text, datos: Datos, token: Text (opcional) --> enviarDemo() -->
      Datos <--
                 |
                 --------------------------------------
```

### gestionar

Implementación: [src/tools/gestionar.php](../src/tools/gestionar.php).

```text
                 -------- gestionar --------
                 |
                 |
                 |
db: Deposito --> instalarEsquema() -->
                 |
                 |
db: Deposito --> actualizarPaneles() -->
                 |
                 |
db: Deposito --> actualizarSoporte() -->
                 |
                 |
db: Deposito, correo: Text, nombre: Text --> crearTecnico() -->
                 |
                 |
db: Deposito --> actualizarContacto() -->
                 |
                 |
db: Deposito --> actualizarContrasenas() -->
                 |
                 |
db: Deposito --> actualizarRoles() -->
                 |
                 |
db: Deposito, config: Datos --> crearDemo() -->
                 |
                 --------------------------------------
```

### sembrar-simuladas

Implementación: [src/tools/sembrar-simuladas.php](../src/tools/sembrar-simuladas.php).

```text
                 -------- sembrar-simuladas --------
                 |
                 |
                 |
                 aleatorio() -->
      R <--
                 |
                 |
db: Deposito, usuario: Datos --> llaveroParaSimular() -->
      Datos <--
                 |
                 |
db: Deposito, correo: Text --> sembrar() -->
      Z <--
                 |
                 --------------------------------------
```

### Recursos y archivos de soporte

- [`src/tools/iniciar-local.ps1`](../src/tools/iniciar-local.ps1).

## Aclaraciones del Diseño

Los contratos de clase se interpretan con las invariantes del componente descritas al comienzo. Los auxiliares privados se mantienen encapsulados; los callbacks y adaptadores de plataforma completan los flujos públicos. Los nombres de tipos de plataforma se mantienen para enlazar adaptadores sin inventar entidades. Las bibliotecas externas se consumen mediante su API pública.

Los ejemplos de Sprint 0 aportan la estructura documental; no sustituyen las firmas ni las reglas actuales del Sprint 3. La implementación remota del sprint anterior se contrasta con los archivos actuales, excluyendo inventarios de funciones minificadas de terceros.

## Reglas Generales

- Lenguaje objetivo: PHP para utilidades CLI.
- Ubicación de implementación: `src/tools/`.
- Mantener la separación de responsabilidades y los contratos entre carpetas. Helpers privados mínimos; no ampliar la API pública sin modificar antes este diseño.
- Conservar cabeceras, autoría y contratos de entradas, salida y descripción. No modificar código de terceros para imponer documentación propia.
- No exponer estado privado en pruebas ni introducir credenciales, cuentas maestras, coordenadas personales o respuestas de éxito ficticias.
- Documentar el propietario del estado mutable: hilo de UI, ejecutor de captura/cola, petición HTTP o transacción de persistencia. No declarar seguridad entre hilos sin el mecanismo que la garantiza.
- Probar comportamiento público, errores, límites y aislamiento. Informar por separado compilación, pruebas ejecutadas, omitidas y ensayos físicos pendientes.
- Diferenciar HU del Sprint 3 de adelantos HU-06, HU-08, HU-12 y HU-13 del Sprint 4 según README. No convertir planes de suscripción o carcasa en funcionalidades existentes.

### Referencias

- [Prompt de generación SDD](prompts/tools_prompt.md).
- [README y validación](../README.md).
- [Formato de referencia del Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc).
- [Diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc).
