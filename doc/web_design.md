# Diseño de web

Revisión: 10/12/2026 · Sprint 3, con adelantos del Sprint 4.

## Diseño del componente

`index.php` sirve una lista permitida de recursos y páginas; `.htaccess` conserva la base de instalación. `publica` presenta OZORA, packs y formulario de contacto; `acceso` concentra autenticación y recuperación. Los paneles PHP de administrador, organización y jefe montan únicamente sus secciones. `compartido` aporta sesión, formularios, consultas, mapas, estadísticas, exportaciones y asistente.

**Flujo:** vista → LogicaFake → REST → negocio. Sesion guarda token/identidad en sessionStorage; exigirPanel consulta la sesión remota antes de mostrar contenido. conSesion vuelve al acceso en 401. El guardabosques utiliza Android y no recibe un panel web.

**Administrador:** resumen y tarjetas completas de consultas; organizaciones con contacto, pack, estado de la cuenta y acciones alineadas. La etiqueta representa USUARIOS.activo, nunca un campo de ORGANIZACIONES. Borrado definitivo requiere confirmación que enumera datos afectados.

**Organización:** cupo de parque y vinculados separados; jefes propios editables, guardabosques consultables y filtrables; evolución de O₃, mejor/peor calidad y comparación de dos parques. **Jefe:** estadísticas de su único parque sin selector ni pestaña redundante; rutas con pantalla de detalle y volver; trabajadores; inventario con vincular/liberar y última actividad.

**Consultas:** lista izquierda, chat derecho y nueva consulta en dialog modal. Mensaje propio a la derecha comparando id_autor con la cuenta actual; no se deduce propiedad por es_tecnico. Pendiente naranja, respondida amarilla y resuelta verde. Crear o responder no interpreta texto del usuario como HTML. Vinculado azul, disponible verde e inactivo rojo en llaveros.

**Mapas y gráficos:** Leaflet de terceros, atribución, unidad, fechas y leyenda. Concentración suavizada con pesos gaussianos locales, sigma adaptable 35..140 m y corte a tres sigmas; se promedian valores, no se suman por densidad. Los niveles son orientativos. Gráficos SVG con margen para ejes; PDF mediante impresión de la sección y XLSX generado localmente sin fórmulas introducidas por usuarios.

**Diseño:** sidebar y superficie blanca estables; desplazamiento del contenido interno, cuatro esquinas redondeadas, entradas coherentes y búsquedas anchas. Maximización del mapa y asistente con capas compatibles. SVG de SENDA para marca y favicon, con ICO/PNG para compatibilidad. Datos/estado vacío/error se presentan sin inventar medidas.

**Pruebas:** suites de proxy y mapa; pruebas HTTP de recursos y permisos. La inspección visual se registra aparte y no se sustituye por una compilación.

## Contratos y notación

N: natural; Z: entero; R: real; B: booleano; Text: texto; [T]: colección; Nulo: ausencia. `entrada --> operación() --> salida` describe efectos y resultado. Los tipos de plataforma conservan su nombre cuando describen un adaptador concreto. El contrato detallado de cada función figura junto a su implementación; los callbacks forman parte del flujo que los registra. No se generan operaciones ficticias a partir de bibliotecas de terceros.

## Referencias de implementación

- [Código del componente](../src/web/).
- [README y ejecución de pruebas](../README.md).
- [Prompt del componente](prompts/web_prompt.md).
