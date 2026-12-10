# Diseño de config

Revisión: 10/12/2026 · Sprint 3, con adelantos del Sprint 4.

## Diseño del componente

`example.php` enumera las opciones de conexión, entorno, URL de aplicación, correo y asistente. No contiene credenciales de despliegue. La configuración efectiva se carga desde SENDA_CONFIG o local.php privado, excluido de Git.

**Entrada:** ruta de configuración y variables de entorno admitidas. **Salida:** configuración validada para PDO, sesiones, límites, correo y proveedor del asistente. Producción usa HTTPS y un usuario de base limitado; un entorno local no autoriza ejecutar tests contra producción.

Correo puede utilizar buzón de archivos en pruebas o SMTP/transportes configurados en producción. La aceptación SMTP no prueba que exista un buzón ni que se lea el mensaje. Clave del asistente, contraseña SMTP y tokens no aparecen en diseños, prompts, fixtures compartidos ni logs públicos.

**Pruebas:** EntornoLocal y Mysql.php rechazan integración fuera de localhost, base *_test o correo que no sea file. La configuración de Gradle del usuario controla SENDA_API_BASE para Android sin versionar secretos.

## Contratos y notación

N: natural; Z: entero; R: real; B: booleano; Text: texto; [T]: colección; Nulo: ausencia. `entrada --> operación() --> salida` describe efectos y resultado. Los tipos de plataforma conservan su nombre cuando describen un adaptador concreto. El contrato detallado de cada función figura junto a su implementación; los callbacks forman parte del flujo que los registra. No se generan operaciones ficticias a partir de bibliotecas de terceros.

## Referencias de implementación

- [Código del componente](../src/config/).
- [README y ejecución de pruebas](../README.md).
- [Prompt del componente](prompts/config_prompt.md).
