# Prompt SDD · microprocesador

## Objetivo y alcance

Implementa de forma completa `src/microprocesador/` a partir de `doc/microprocesador_design.md`. Responsabilidad: Programa para SparkFun Pro nRF52840 Mini. Separa adquisición, codificación, publicidad BLE, batería y diagnóstico. El bucle principal publica O3, temperatura y batería sin contactar al servidor.. Este prompt se envía en el mismo chat que los otros módulos, pero cada contrato debe poder verificarse en archivos.

## Entradas normativas

- Lee `doc/microprocesador_design.md` y `doc/materiales/referencias/plantilla-sdd.md`.
- Consulta `doc/android_design.md` para sus contratos y límites.

## /specify · Criterios de aceptación del Sprint 3

Conservar adquisición, atribución original y protocolo tipado de ozono, temperatura y batería. Fake solo explícito; no inventar batería ausente. Compilar no flashea ni certifica calibración o carcasa.

Distinguir las HU de gestión del Sprint 3 de los adelantos HU-06/08/12/13 del Sprint 4 según README.md. Las reglas vigentes están en el diseño actualizado; no reproducir restricciones obsoletas de Sprint 0/2.

## /plan · Estrategia

Lee el código existente y el inventario de funciones. Expón dependencias, invariantes, archivos afectados y pruebas antes de editar. Si falta una especificación, registra la carencia y solicita la decisión mínima necesaria; no la sustituyas por un supuesto oculto. Para una carpeta vacía, crea toda su estructura conforme al diseño y a los recursos suministrados.

## /tasks · Secuencia de trabajo

1. Contrastar tipos y firmas con módulos ya generados; registrar la adaptación de contexto autenticado entre cliente y servidor.
2. Preparar clases/modelos y dependencias internas; no mover reglas de negocio a vistas ni a transporte.
3. Implementar flujos normales y errores; preservar restricciones y compatibilidad de la implementación previa.
4. Preparar pruebas de comportamiento público, límites, aislamiento y sincronización.
5. Revisar correspondencia diseño/código y referencias entre carpetas.

## /implement · Validación y entrega

Compilar con arduino-cli compile --fqbn adafruit:nrf52:sparkfunnrf52840mini src/microprocesador. Verificar tipos 11/12/14, Major de O3 con contador 5 igual a 2821, vuelta del contador, centésimas negativas y sentinelas. No flashear para probar.

Entrega los archivos completos, una lista concreta de cambios, comandos ejecutados y sus resultados. Distingue pruebas pasadas, omitidas y bloqueadas. No certifiques comportamiento de hardware o servidor que no hayas observado.

## Reglas compartidas

- Fuente de verdad: el diseño del módulo, el catálogo de datos y las referencias del profesor en doc/materiales/referencias. No depender de recuerdos de este chat; releer los contratos antes de cada módulo.
- Mantener doc/, src/, agents/, AUTHORS.md, README.md y .gitignore. No modificar agents. Una carpeta de primer nivel de src corresponde a un xxx_design.md y un xxx_prompt.md.
- Diseñar primero, implementar después. No inventar interfaces ni añadir métodos públicos ausentes del diseño. Helpers privados mínimos y responsabilidades separadas.
- N, Z, R, B, Text, agregaciones y colecciones para contratos lógicos; + público, - privado; --> efectos, <-- consulta, --x estático. No exponer estado privado en pruebas.
- Cabecera de archivo: Nombre, Descripción, Copyright (c) 2026 Equipo 2 - SENDA / OZORA, Fecha, Autores (Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi), Aportación. Conservar fechas y atribuciones históricas. Base original Jordi Bataller i Mascarell en el firmware.
- Cada función con nombre debe tener contrato de entradas/salida y descripción breve entre líneas discontinuas. No introducir comentarios en JSON ni alterar formatos o código de terceros para forzar una cabecera.
- Estado mutable: confinarlo al hilo del componente o usar mecanismos explícitos. Persistencia concurrente: transacciones, bloqueo y claves de integridad. No prometer thread-safety sin comprobarla.
- No incluir credenciales, datos personales reales, contraseñas maestras ni éxitos simulados. No ejecutar pruebas de escritura en producción.
- No iniciar emuladores, subir firmware, instalar en teléfonos, desplegar, hacer commit, push, merge ni crear copias de seguridad automáticamente.

## Inventario de partida

- `src/microprocesador/Bateria.h`
- `src/microprocesador/EmisoraBLE.h`
- `src/microprocesador/LED.h`
- `src/microprocesador/Medidor.h`
- `src/microprocesador/Publicador.h`
- `src/microprocesador/PuertoSerie.h`
- `src/microprocesador/microprocesador.ino`

## Temporización

Conservar el ciclo secuencial original: publicar O3, temperatura y batería con 3000 ms como último argumento de cada llamada a publicarMedida. Sin temporizador global ni restricción adicional de intervalo. El período total es la suma de los tres anuncios más la adquisición.
