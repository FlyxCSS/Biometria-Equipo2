# Diseño de microprocesador

Especificación del Sprint 3, con los adelantos de Sprint 4 indicados en README.

## Diseño del Componente

El sketch microprocesador.ino compone Medidor, Publicador, EmisoraBLE, Bateria, LED y PuertoSerie. Se conserva la base de Jordi Bataller i Mascarell y su atribución. El equipo integra medidas tipadas, contador, adquisición y diagnóstico; no atribuye como propia toda la biblioteca Bluefruit.

**Flujo:** adquisición real o fake explícito → codificación → major con tipo en byte alto y contador bajo → minor con valor → anuncio iBeacon. Ozono en ppb entero; temperatura en centésimas con signo; batería solo cuando el divisor externo permite una lectura válida. Android valida UUID, tipo y disponibilidad antes de preparar mediciones.

`USAR_MEDIDA_FAKE=false` conserva el sensor real; true selecciona 33 ppb y 23.45 C. La trama no transporta un flag de simulación, por lo que un ensayo ficticio no se presenta como observación ambiental real. Los tres intervalos de publicarMedida son secuenciales; no existe un periodo global adicional.

**Límites:** calibración, alimentación, divisor de batería, carcasa, resistencia a agua/caídas y flujo de aire se verifican con montaje físico. El software o el modelo GLB de la carcasa no certifican esos ensayos. Objetivo de compilación: SparkFun Pro nRF52840 Mini con núcleo Adafruit nRF52/Bluefruit.

**Prueba:** arduino-cli compile --fqbn adafruit:nrf52:sparkfunnrf52840mini src/microprocesador. Compilar no flashea la placa.

### Tipos y notación

N, Z, R, B y Text representan naturales, enteros, reales, booleanos y texto. [T] es una colección y Nulo indica ausencia. Dato es un valor auxiliar opaco; Datos es una agregación de campos del contrato. Los modelos propios mantienen el nombre de su ficha.

Entorno y Pantalla representan el contexto y la interfaz de la plataforma. Deposito, DepositoLocal y Filas encapsulan la conexión y los resultados de persistencia. Location representa una posición de Android. Resultado, Funcion y los tipos Callback representan funciones de respuesta; BiometricPromptAuthenticationResult es el resultado de la autenticación biométrica. Los tipos opacos no autorizan a mezclar responsabilidades de las capas.

Los diagramas utilizan la disposición vertical de la referencia: atributos junto a la barra, entradas a la izquierda de la operación y salida debajo con `<--`. Una operación sin salida no devuelve un valor. `--x` identifica operaciones estáticas. `-`, `#` y `~` indican miembros privados, protegidos e internos; los demás contratos de operación constituyen la interfaz pública. Las operaciones auxiliares se identifican junto a la barra sin expandir sus firmas. Las sobrecargas públicas conservan sus distintas entradas.

La respuesta lógica de operaciones asíncronas se obtiene mediante callback o promesa en la implementación. No es un valor síncrono ni permite bloquear la interfaz. Los callbacks anónimos pertenecen al flujo que los registra. Leaflet y otras dependencias externas se consumen con su API y licencia, sin rediseñar sus funciones minificadas como clases de SENDA.

### Bateria

Implementación: [src/microprocesador/Bateria.h](../src/microprocesador/Bateria.h).

```text
                 -------- Bateria --------
                 |
                 |
                 |
                 medirPorcentaje() -->
      N <--
                 |
                 --------------------------------------
```

### EmisoraBLE

Implementación: [src/microprocesador/EmisoraBLE.h](../src/microprocesador/EmisoraBLE.h).

```text
                 -------- EmisoraBLE --------
                 | - * nombreEmisora: Text
                 | - fabricanteID: N
                 | - txPower: Z
                 |
                 |
                 |
nombreEmisora_: [Text], fabricanteID_: N, txPower_: Z --> EmisoraBLE() -->
      EmisoraBLE <--
                 |
                 |
                 encenderEmisora() -->
                 |
                 |
cbce: CallbackConexionEstablecida, cbct: CallbackConexionTerminada --> encenderEmisora() -->
                 |
                 |
                 detenerAnuncio() -->
                 |
                 |
                 estaAnunciando() -->
      B <--
                 |
                 |
beaconUUID: [N], major: N, minor: N, rssi: Z --> emitirAnuncioIBeacon() -->
                 |
                 |
carga: [Text], tamanyoCarga: N --> emitirAnuncioIBeaconLibre() -->
                 |
                 |
cb: CallbackConexionEstablecida --> instalarCallbackConexionEstablecida() -->
                 |
                 |
cb: CallbackConexionTerminada --> instalarCallbackConexionTerminada() -->
                 |
                 |
connHandle: N --> getConexion() -->
      BLEConnection <--
                 |
                 --------------------------------------
```

### LED

Implementación: [src/microprocesador/LED.h](../src/microprocesador/LED.h).

```text
                 -------- LED --------
                 | - numeroLED: Z
                 | - encendido: B
                 |
                 |
                 |
numero: Z --> LED() -->
      LED <--
                 |
                 |
                 encender() -->
                 |
                 |
                 apagar() -->
                 |
                 |
                 alternar() -->
                 |
                 |
tiempo: Z --> brillar() -->
                 |
                 --------------------------------------
```

### LED

Implementación: [src/microprocesador/LED.h](../src/microprocesador/LED.h).

```text
                 -------- LED --------
                 |
                 |
                 |
tiempo: Z --> esperar() -->
                 |
                 --------------------------------------
```

### Medidor

Implementación: [src/microprocesador/Medidor.h](../src/microprocesador/Medidor.h).

```text
                 -------- Medidor --------
                 | - PIN_VGAS: Z
                 | - PIN_VREF: Z
                 | - PIN_VTEMP: Z
                 | - ADC_MAX: R
                 | - ADC_V: R
                 | - SENSIBILIDAD_O3: R
                 | - NUM_MUESTRAS: Z
                 | - offsetCero: R
                 | - ultimaTemperatura: R
                 | - ALIMENTACION_SENSOR_V: R
                 |
                 | - rawAVoltios: operación auxiliar privada
                 |
                 |
                 medidaFakeO3() -->
      R <--
                 |
                 |
                 medidaFakeTemperatura() -->
      R <--
                 |
                 |
                 Medidor() -->
      Medidor <--
                 |
                 |
                 iniciarMedidor() -->
                 |
                 |
                 medirO3() -->
      R <--
                 |
                 |
                 medirTemperatura() -->
      R <--
                 |
                 --------------------------------------
```

### Publicador

Implementación: [src/microprocesador/Publicador.h](../src/microprocesador/Publicador.h).

```text
                 -------- Publicador --------
                 | - beaconUUID[16]: N
                 | + laEmisora: EmisoraBLE
                 |
                 |
                 |
                 encenderEmisora() -->
                 |
                 |
tipo: Dato, valor: N, contador: N, tiempo: Dato --> publicarMedida() -->
                 |
                 --------------------------------------
```

### Publicador

Implementación: [src/microprocesador/Publicador.h](../src/microprocesador/Publicador.h).

```text
                 -------- Publicador --------
                 |
                 |
                 |
ppm: R --> ozono() -->
      N <--
                 |
                 |
grados: R --> temperatura() -->
      N <--
                 |
                 |
tipo: Dato, contador: N --> construirMajor() -->
      N <--
                 |
                 --------------------------------------
```

### PuertoSerie

Implementación: [src/microprocesador/PuertoSerie.h](../src/microprocesador/PuertoSerie.h).

```text
                 -------- PuertoSerie --------
                 |
                 |
                 |
baudios: Z --> PuertoSerie() -->
      PuertoSerie <--
                 |
                 |
                 esperarDisponible() -->
                 | - escribir: operación auxiliar privada
                 |
                 --------------------------------------
```

### microprocesador

Implementación: [src/microprocesador/microprocesador.ino](../src/microprocesador/microprocesador.ino).

```text
                 -------- microprocesador --------
                 |
                 |
                 |
                 inicializarPlaquita() -->
                 |
                 |
                 setup() -->
                 |
                 |
                 lucecitas() -->
                 |
                 |
                 loop() -->
                 |
                 --------------------------------------
```

## Aclaraciones del Diseño

Los contratos de clase se interpretan con las invariantes del componente descritas al comienzo. Los auxiliares privados se mantienen encapsulados; los callbacks y adaptadores de plataforma completan los flujos públicos. Los nombres de tipos de plataforma se mantienen para enlazar adaptadores sin inventar entidades. Las bibliotecas externas se consumen mediante su API pública.

Los ejemplos de Sprint 0 aportan la estructura documental; no sustituyen las firmas ni las reglas actuales del Sprint 3. La implementación remota del sprint anterior se contrasta con los archivos actuales, excluyendo inventarios de funciones minificadas de terceros.

## Reglas Generales

- Lenguaje objetivo: C++/Arduino para nRF52840.
- Ubicación de implementación: `src/microprocesador/`.
- Mantener la separación de responsabilidades y los contratos entre carpetas. Helpers privados mínimos; no ampliar la API pública sin modificar antes este diseño.
- Conservar cabeceras, autoría y contratos de entradas, salida y descripción. No modificar código de terceros para imponer documentación propia.
- No exponer estado privado en pruebas ni introducir credenciales, cuentas maestras, coordenadas personales o respuestas de éxito ficticias.
- Documentar el propietario del estado mutable: hilo de UI, ejecutor de captura/cola, petición HTTP o transacción de persistencia. No declarar seguridad entre hilos sin el mecanismo que la garantiza.
- Probar comportamiento público, errores, límites y aislamiento. Informar por separado compilación, pruebas ejecutadas, omitidas y ensayos físicos pendientes.
- Diferenciar HU del Sprint 3 de adelantos HU-06, HU-08, HU-12 y HU-13 del Sprint 4 según README. No convertir planes de suscripción o carcasa en funcionalidades existentes.

### Referencias

- [Prompt de generación SDD](prompts/microprocesador_prompt.md).
- [README y validación](../README.md).
- [Formato de referencia del Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc).
- [Diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc).
