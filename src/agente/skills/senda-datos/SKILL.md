---
name: senda-datos
description: Consulta de solo lectura de los datos propios de SENDA (sesión, última medición del parque, historial del trabajador) con el token del usuario que pregunta.
---

# Datos de SENDA (MCP)

Servidor: [`servidor.js`](servidor.js). Transporte stdio. Variables de entorno:

| Variable | Uso |
| --- | --- |
| `SENDA_TOKEN` | Token de sesión (64 hex) de la cuenta que pregunta. Nunca se guarda en el repositorio ni se devuelve al modelo. |
| `SENDA_API` | Opcional. Base de la API (por defecto `https://jvaldeo.upv.edu.es/senda/api/v1`; en local, `http://127.0.0.1:8080/api/v1`). |

## Herramientas

- `sesion_actual`: rol, parque y llavero. Llamarla primero para saber qué se puede consultar.
- `ultima_medicion_parque`: solo `jefe_parque`. Última lectura O3 con estado (buena < 45 ppb, moderada < 75, mala ≥ 75) y zona aproximada.
- `mis_mediciones`: solo `trabajador`. Hasta 100 lecturas, filtro `desde` y resumen. Excluye del resumen las lecturas simuladas.

## Garantías

- Solo hace `GET`. No hay ninguna herramienta que cree, modifique o borre datos.
- Los permisos los decide el servidor de SENDA con el token: un trabajador no puede ver el parque ni otras cuentas.
- No devuelve correo ni foto; las coordenadas salen redondeadas (~100 m) y solo si se piden o hacen falta.
