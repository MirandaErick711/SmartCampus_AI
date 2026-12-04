# Dataset de evaluación (preliminar)

`casos_sinteticos.csv`: 50 casos **sintéticos** (inventados por el equipo; no son incidencias reales ni contienen datos personales).

| Columna | Significado |
|---|---|
| `id` | Código del caso (C01…C50) |
| `titulo`, `descripcion` | Lo que escribiría un usuario |
| `categoria`, `prioridad` | Clasificación de **referencia**. Debe ser revisada por al menos dos integrantes antes de calcular métricas. |
| `imagen` | Nombre de un archivo dentro de `storage/app/evaluacion/imagenes/`. Vacío = sin foto. Los métodos con imagen (`gemini_multimodal`: texto + foto; `gemini_imagen`: solo foto) se evalúan únicamente en filas con imagen, para comparar sobre los mismos casos. |

Criterios de prioridad: **Crítica** riesgo inmediato; **Alta** servicio esencial inoperativo; **Media** falla parcial o con alternativa; **Baja** molestia menor.

Limitación: los casos los redactó el equipo conociendo el sistema, lo que puede favorecer al método de reglas. Por eso se incluyen casos sin palabras clave obvias. Los resultados son **preliminares** y no se pueden generalizar a incidencias reales.
