# Diseño de tools

Revisión: 10/12/2026 · Sprint 3, con adelantos del Sprint 4.

## Diseño del componente

gestionar.php está restringido a CLI: instalación en base vacía, migraciones incrementales, cuentas técnicas, envío de correo y operaciones explícitas de administración. No se expone por el router web. Su configuración decide el destino; comprobarla antes de cualquier operación de escritura.

iniciar-local.ps1 inicia herramientas portables locales ya preparadas; no instala ni reemplaza una base. tools/bbdd/index.php es un visor local de solo lectura y no se publica bajo la web. enviar-demo.php prepara/envía datos de demostración según sus argumentos; sembrar-simuladas.php genera lecturas marcadas simulada para cuentas concretas y exige autorización/destino explícitos.

**Entrada:** comando CLI, argumentos y configuración privada. **Salida:** mensajes de operación/código de salida o servidor local. Los scripts de administración no constituyen una prueba de aceptación y no deben mezclarse con los casos automatizados de tests.

**Actualización:** instalar se niega a sobrescribir una base con tablas. actualizar-paneles prepara rutas e inventario y retira estado de organización si existe. Las migraciones de reconciliación se revisan aparte antes de importarlas. Nunca imprimir contraseñas o tokens en informes compartidos.

**Pruebas:** sintaxis PHP/PowerShell y comprobación de rutas privadas en integración. No iniciar automáticamente tareas contra Plesk ni enviar correos reales al revisar esta documentación.

## Contratos y notación

N: natural; Z: entero; R: real; B: booleano; Text: texto; [T]: colección; Nulo: ausencia. `entrada --> operación() --> salida` describe efectos y resultado. Los tipos de plataforma conservan su nombre cuando describen un adaptador concreto. El contrato detallado de cada función figura junto a su implementación; los callbacks forman parte del flujo que los registra. No se generan operaciones ficticias a partir de bibliotecas de terceros.

## Referencias de implementación

- [Código del componente](../src/tools/).
- [README y ejecución de pruebas](../README.md).
- [Prompt del componente](prompts/tools_prompt.md).
