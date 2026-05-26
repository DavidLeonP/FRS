# Matriz de Modulos

## Vista rapida

| Modulo | Proposito funcional | Cuando usarlo | Resultado esperado |
| --- | --- | --- | --- |
| `Login` | Autenticar al usuario | Siempre al inicio | Acceso habilitado |
| `Dashboard` | Ver salud del sistema y accesos | Al entrar y al retomar trabajo | Confirmacion operativa |
| `Portfolio` | Ver casos y reportes recientes | Para retomar o supervisar casos | Navegacion y trazabilidad |
| `Company or Project Setup` | Crear el contexto del caso | Al iniciar un caso nuevo | Caso activo listo |
| `Financial Data Workspace` | Declarar base financiera y validaciones | Antes del analisis | Base financiera estructurada |
| `Statements & Mapping` | Cargar y normalizar estados | Cuando existen estados historicos | Estados guardados y mapeados |
| `Accounting Workspace` | Gestionar periodos, catalogo, journal y movimientos | Para operacion contable y control | Base operativa controlada |
| `Journal Entries` | Registrar asientos manuales | Ajustes, reclasificaciones, provisiones | Libro diario controlado |
| `Movements Workspace` | Registrar actividad nativa | Ventas, pagos, compras, cobranzas | Movimientos posteados |
| `Reconciliation` | Revisar consistencia operativa | Antes del analisis o del reporte | Alertas operativas visibles |
| `Scenario Builder` | Crear y comparar escenarios | En casos proyectados o de factibilidad | Escenarios activos y comparables |
| `Assumptions Workspace` | Cargar supuestos | Antes de analisis proyectado | Parametros de planeacion listos |
| `Analysis Workspace` | Revisar indicadores | Cuando ya existe base financiera o supuestos | Diagnostico cuantitativo |
| `Findings Workspace` | Interpretar hallazgos | Despues del analisis | Recomendaciones accionables |
| `Report Workspace` | Preparar y archivar el informe | Al cierre del caso | Version archivada |

## Dependencias funcionales

### Dependencias base
- `Setup` depende de login y sesion activa.
- `Financial Data`, `Statements`, `Scenarios`, `Assumptions`, `Analysis`, `Findings`, `Report`, `Reconciliation`, `Journal Entries` y `Portfolio` operan mejor cuando existe un `analysis case` activo.

### Dependencias analiticas
- `Analysis` depende de una base financiera o de supuestos cargados.
- `Findings` depende de `Analysis`.
- `Report Workspace` depende de `Analysis` y `Findings`.

### Dependencias operativas
- `Journal Entries` y `Movements` dependen de catalogo y periodos.
- `Reconciliation` depende de actividad operativa registrada.

## Secuencia recomendada por prioridad

### Prioridad 1
- `Login`
- `Dashboard`
- `Setup`

### Prioridad 2
- `Financial Data Workspace`
- `Statements & Mapping`

### Prioridad 3
- `Accounting Workspace`
- `Journal Entries`
- `Movements Workspace`
- `Reconciliation`

### Prioridad 4
- `Scenario Builder`
- `Assumptions Workspace`
- `Analysis Workspace`
- `Findings Workspace`

### Prioridad 5
- `Report Workspace`
- `Portfolio`

## Reglas de uso recomendadas
- Usar `Portfolio` como bandeja de seguimiento, no como punto inicial de configuracion.
- Usar `Reconciliation` antes de emitir conclusiones cuando se empleen movimientos nativos.
- Usar `Scenario Builder` antes de cambiar supuestos si se van a comparar variantes.
- Usar `Report Workspace` solo cuando el caso ya tenga lectura financiera y findings suficientemente revisados.
