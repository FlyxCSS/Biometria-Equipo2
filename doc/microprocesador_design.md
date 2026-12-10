# Diseño de microprocesador

Revisión: 10/12/2026 · Sprint 3, con adelantos del Sprint 4.

## Diseño del componente

El sketch microprocesador.ino compone Medidor, Publicador, EmisoraBLE, Bateria, LED y PuertoSerie. Se conserva la base de Jordi Bataller i Mascarell y su atribución. El equipo integra medidas tipadas, contador, adquisición y diagnóstico; no atribuye como propia toda la biblioteca Bluefruit.

**Flujo:** adquisición real o fake explícito → codificación → major con tipo en byte alto y contador bajo → minor con valor → anuncio iBeacon. Ozono en ppb entero; temperatura en centésimas con signo; batería solo cuando el divisor externo permite una lectura válida. Android valida UUID, tipo y disponibilidad antes de preparar mediciones.

`USAR_MEDIDA_FAKE=false` conserva el sensor real; true selecciona 33 ppb y 23.45 C. La trama no transporta un flag de simulación, por lo que un ensayo ficticio no se presenta como observación ambiental real. Los tres intervalos de publicarMedida son secuenciales; no existe un periodo global adicional.

**Límites:** calibración, alimentación, divisor de batería, carcasa, resistencia a agua/caídas y flujo de aire se verifican con montaje físico. El software o el modelo GLB de la carcasa no certifican esos ensayos. Objetivo de compilación: SparkFun Pro nRF52840 Mini con núcleo Adafruit nRF52/Bluefruit.

**Prueba:** arduino-cli compile --fqbn adafruit:nrf52:sparkfunnrf52840mini src/microprocesador. Compilar no flashea la placa.

## Contratos y notación

N: natural; Z: entero; R: real; B: booleano; Text: texto; [T]: colección; Nulo: ausencia. `entrada --> operación() --> salida` describe efectos y resultado. Los tipos de plataforma conservan su nombre cuando describen un adaptador concreto. El contrato detallado de cada función figura junto a su implementación; los callbacks forman parte del flujo que los registra. No se generan operaciones ficticias a partir de bibliotecas de terceros.

## Referencias de implementación

- [Código del componente](../src/microprocesador/).
- [README y ejecución de pruebas](../README.md).
- [Prompt del componente](prompts/microprocesador_prompt.md).
