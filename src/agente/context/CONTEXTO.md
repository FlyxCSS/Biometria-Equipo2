# Contexto de dominio del asistente

## Qué mide SENDA

- Cada trabajador lleva un **llavero** que mide **ozono troposférico (O3)** en **ppb** (partes por mil millones) y temperatura. El móvil añade la posición GPS y envía las lecturas al servidor.
- Son **mediciones orientativas** de un sensor de bajo coste: útiles para ver tendencias y comparar zonas, no sustituyen a una estación oficial. Las lecturas marcadas `simulada: true` vienen del modo de prueba del firmware y no deben interpretarse como aire real.
- Roles: `trabajador` (ve sus mediciones), `jefe_parque` (ve la última medición de su parque), `organizacion` y `proveedor` (técnico).

## Umbrales que usa la app (aviso durante y después de una ruta)

| Estado | Ozono del llavero |
| --- | --- |
| Buena | menos de 45 ppb |
| Moderada | de 45 a 75 ppb |
| Mala | 75 ppb o más |

Umbral de referencia configurable: 60 ppb (buena < 0,75 × umbral; mala ≥ 1,25 × umbral).

## Unidades y referencias oficiales

- Conversión aproximada para el ozono (20 °C, 1 atm): **1 ppb ≈ 2,0 µg/m³**. Las fuentes oficiales y CAMS publican en µg/m³.
- Unión Europea (Directiva 2008/50/CE), ozono:
  - Umbral de **información** a la población: 180 µg/m³ (≈ 90 ppb) de media horaria.
  - Umbral de **alerta**: 240 µg/m³ (≈ 120 ppb) de media horaria.
  - Valor objetivo de protección de la salud: 120 µg/m³ (≈ 60 ppb) como máximo diario de medias octohorarias.
- OMS (guías 2021): 100 µg/m³ (≈ 50 ppb) como máximo diario de medias octohorarias.
- El ozono sube con **sol intenso y calor** (se forma a partir de NO2 y compuestos orgánicos con radiación UV). Suele alcanzar el máximo a media tarde y bajar por la noche. Por eso conviene mirar radiación, temperatura y viento al explicar picos.

## Fuentes externas

| Fuente | Qué aporta | Acceso en esta prueba |
| --- | --- | --- |
| Open-Meteo Air Quality (modelo CAMS de Copernicus) | Ozono, NO2, PM10, PM2,5 e índice europeo (EAQI) modelizados en una coordenada | Skill `medio-ambiente` (sin clave) |
| Open-Meteo Forecast | Temperatura, humedad, viento y radiación solar | Skill `medio-ambiente` (sin clave) |
| Red de vigilancia de la Generalitat Valenciana, EEA, MITECO | Mediciones **oficiales** de estaciones | Pendiente: futuro MCP propio; de momento, búsqueda web |
| AEMET | Meteorología oficial y avisos | Pendiente (requiere clave gratuita) |

CAMS es un **modelo**, no una medición en el parque: sirve como contexto, no para desmentir al llavero.

## Ubicación por defecto

Parque de prueba en Gandia: latitud 38,9962, longitud -0,1660. Para consultar fuentes externas se usa esta ubicación aproximada, **nunca** las coordenadas exactas de un recorrido.

## Reglas de respuesta

1. Citar la fuente de cada dato y la hora a la que se refiere.
2. Si las fuentes no coinciden, decirlo y explicar posibles causas (sensor orientativo, modelo de baja resolución, hora distinta, sombra o tráfico cercano).
3. No dar diagnósticos ni consejos médicos. Ante valores altos: informar del nivel y remitir a las recomendaciones oficiales (por ejemplo, las de la Conselleria de Sanidad o el Ministerio de Sanidad).
4. Si falta un dato (sin sesión, sin lecturas, fuente caída), decirlo claramente en lugar de suponerlo.
