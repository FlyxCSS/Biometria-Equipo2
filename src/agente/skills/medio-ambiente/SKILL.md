---
name: medio-ambiente
description: Contexto ambiental externo en un punto (calidad del aire del modelo CAMS y meteorología) para comparar con las mediciones de los llaveros.
---

# Medio ambiente (MCP)

Servidor: [`servidor.js`](servidor.js). Transporte stdio. Sin claves: usa las APIs públicas de [Open-Meteo](https://open-meteo.com/) (calidad del aire basada en CAMS / Copernicus y previsión meteorológica).

## Herramientas

- `calidad_aire_actual(latitud?, longitud?)`: O3 en µg/m³ y ppb aproximados, NO2, PM10, PM2,5, índice europeo EAQI y umbrales de referencia de la UE y la OMS.
- `ozono_por_horas(latitud?, longitud?, dias_atras?)`: serie horaria de O3 hasta 3 días atrás, para comparar con las horas de las lecturas.
- `tiempo_actual(latitud?, longitud?)`: temperatura, humedad, viento y radiación solar.

Sin coordenadas usa el parque de prueba de Gandia. Las coordenadas se redondean a 2 decimales (~1 km) antes de salir.

## Límites

- CAMS es un **modelo** con resolución de kilómetros: da contexto, no sustituye a una estación ni desmiente al llavero.
- Datos oficiales de estaciones (Generalitat Valenciana, EEA, MITECO) y avisos de AEMET quedan para un MCP posterior. Mientras tanto, la búsqueda web puede encontrarlos.
