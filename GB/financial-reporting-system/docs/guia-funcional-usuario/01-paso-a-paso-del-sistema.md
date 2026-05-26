# Paso a Paso del Sistema

## 1. Objetivo de esta guia
Esta guia explica como usar el nuevo sistema funcionalmente, desde la creacion del caso hasta la generacion del informe archivado.

El sistema permite:
- registrar el contexto de una empresa o proyecto;
- cargar base financiera historica;
- registrar asientos y movimientos;
- conciliar actividad operativa;
- construir escenarios y supuestos;
- calcular indicadores y hallazgos;
- generar y archivar reportes ejecutivos.

## 2. Conceptos clave antes de empezar

### 2.1 Que es un `analysis case`
Es el contenedor principal de trabajo. Todo se relaciona con ese caso:
- configuracion;
- datos financieros;
- periodos;
- estados financieros;
- asientos;
- movimientos;
- escenarios;
- supuestos;
- analisis;
- hallazgos;
- reportes.

### 2.2 Que es el escenario activo
Es la variante actual de planeacion usada para:
- supuestos;
- analisis de factibilidad;
- comparacion de escenarios;
- findings;
- generacion del reporte.

### 2.3 Rutas funcionales del sistema
El sistema tiene dos rutas que luego convergen:
- ruta operativa-contable: periodos, catalogo, asientos, movimientos, conciliacion;
- ruta analitica-gerencial: setup, base financiera, estados, escenarios, supuestos, analisis, findings y reportes.

## 3. Flujo recomendado de uso

### Paso 1. Ingresar al sistema
1. Abrir `login.html`.
2. Ingresar usuario y contrasena.
3. Validar acceso.
4. Confirmar en `Dashboard` que el ambiente y la salud de API esten correctos.

Resultado esperado:
- el usuario queda autenticado;
- se habilita el acceso al resto de modulos.

### Paso 2. Revisar `Dashboard`
En `Dashboard` el usuario debe confirmar:
- salud del sistema;
- ambiente actual;
- cantidad de casos de analisis;
- catalogo de cuentas disponible.

Uso funcional:
- sirve como punto de inicio;
- resume si el sistema esta listo para operar;
- ofrece accesos rapidos a setup, data capture, operacion, conciliacion, analisis y reportes.

### Paso 3. Crear o seleccionar el caso en `Company or Project Setup`
En `Company or Project Setup` se define el marco funcional del caso.

Campos principales:
- modo operativo: `company`, `project` o `continuous operations`;
- nombre de empresa o proyecto;
- industria;
- pais;
- moneda;
- norma contable;
- objetivo del analisis;
- responsable de escenarios;
- horizonte en meses;
- referencia benchmark;
- notas de alcance.

Buenas practicas:
- usar un nombre de caso facil de identificar;
- definir claramente si el objetivo es diagnostico historico o factibilidad;
- cargar el horizonte correcto desde el inicio.

Resultado esperado:
- el sistema crea o actualiza el `analysis case`;
- ese caso queda como contexto activo para las siguientes pantallas.

### Paso 4. Capturar la base financiera en `Financial Data Workspace`
Este modulo prepara la base sobre la cual se apoyara el analisis.

Decisiones funcionales clave:
- elegir si la base sera por `uploaded statements`, `posted movements` o `hybrid`;
- definir periodicidad;
- indicar cuantos periodos historicos fueron cargados;
- registrar fecha de corte;
- documentar fuente y notas.

Adicionalmente se pueden registrar:
- totales clave manuales;
- checklist de validacion previa;
- metadata de archivos de balance, resultados, flujo de efectivo y soportes.

Resultado esperado:
- el caso queda con una base financiera declarada;
- el usuario deja claro de donde provienen los saldos;
- queda preparado el paso de estados financieros y mapeo.

### Paso 5. Cargar estados en `Statements & Mapping`
Este modulo normaliza la informacion externa.

Uso paso a paso:
1. Seleccionar o asegurar el periodo.
2. Elegir tipo de estado:
   - `balance_sheet`
   - `income_statement`
   - `cash_flow`
3. Definir origen:
   - `manual`
   - `upload`
   - `integration`
4. Ingresar lineas del estado.
5. Mapear cada cuenta cruda a una cuenta normalizada del catalogo.
6. Guardar el estado.
7. Revisar el panel de mapeo y completar las lineas pendientes.

Cuando usarlo:
- cuando la empresa entrega estados historicos ya elaborados;
- cuando se necesita convertir cuentas externas al catalogo interno del sistema;
- cuando la base analitica no depende solo de movimientos nativos.

Resultado esperado:
- el periodo queda con estados guardados;
- las lineas quedan asociadas al catalogo normalizado;
- la analitica puede apoyarse en esta informacion.

### Paso 6. Gestionar periodos y catalogo en `Accounting Workspace`
Este modulo es la base operativa para control contable.

Se usa para:
- cargar y revisar periodos;
- asegurar el periodo segun fecha de contabilizacion;
- cerrar o reabrir periodos;
- revisar el plan de cuentas;
- crear cuentas adicionales cuando haga falta;
- monitorear salidas tecnicas de operacion.

Cuando usarlo:
- antes de publicar asientos o movimientos;
- cuando el periodo contable aun no existe;
- cuando se requiere ampliar el catalogo.

Regla funcional:
- no se debe postear informacion en un periodo cerrado.

### Paso 7. Registrar asientos en `Journal Entries`
Este modulo se usa para asientos manuales.

Ejemplos:
- ajustes;
- reclasificaciones;
- provisiones;
- depreciaciones;
- cierres;
- correcciones via reverso.

Flujo del asiento:
1. Crear borrador.
2. Ingresar lineas balanceadas.
3. Guardar.
4. Aprobar.
5. Postear.
6. Si es necesario, cancelar antes del posteo o reversar luego del posteo.

Controles:
- cada linea debe ser debito o credito, no ambos;
- el asiento debe cuadrar;
- solo se publica en periodo abierto;
- los reversos quedan trazables.

Resultado esperado:
- el libro diario y el balance de comprobacion se alimentan con datos controlados.

### Paso 8. Registrar movimientos en `Accounting Workspace`
El modulo tambien permite registrar movimientos operativos nativos.

Ejemplos:
- ventas;
- cobranzas;
- compras;
- pagos;
- movimientos manuales con trazabilidad.

Flujo del movimiento:
1. Crear borrador.
2. Registrar fecha, documento, contraparte y lineas.
3. Aprobar.
4. Postear.
5. Cancelar si aun no esta posteado o reversar si ya fue posteado.

Uso funcional:
- capturar actividad real de operacion;
- construir una base financiera desde movimientos;
- relacionar conclusiones del analisis con actividad operativa nativa.

### Paso 9. Revisar `Reconciliation`
Este modulo cruza actividad operativa con saldos contables.

Permite revisar:
- caja;
- clientes;
- proveedores;
- inventario;
- excepciones operativas;
- movimientos pendientes;
- movimientos reversados.

Cuando usarlo:
- antes de emitir diagnosticos o reportes;
- cuando la base es `movements` o `hybrid`;
- cuando existen pendientes que pueden distorsionar la lectura del negocio.

Resultado esperado:
- el usuario conoce si hay alertas operativas antes del analisis;
- la confianza sobre los resultados mejora.

### Paso 10. Crear escenarios en `Scenario Builder`
Este modulo organiza variantes de planeacion.

Tipos de escenario:
- base;
- conservative;
- optimistic;
- custom.

Flujo:
1. Crear escenario base.
2. Clonar a conservador y optimista si hace falta.
3. Seleccionar uno como escenario activo.
4. Comparar margen operativo, NPV y findings criticos.

Uso funcional:
- evaluar sensibilidad;
- separar un diagnostico historico de una proyeccion futura;
- documentar aprobacion bajo condiciones.

### Paso 11. Registrar supuestos en `Assumptions Workspace`
Este modulo alimenta la logica de planeacion y factibilidad.

Variables principales:
- ventas base;
- crecimiento;
- costo variable;
- costos fijos;
- dias de cobro;
- dias de pago;
- dias de inventario;
- CAPEX;
- deuda;
- tasa de interes;
- plazo de deuda;
- tasa de impuesto;
- dividendos;
- caja minima;
- tasa de descuento.

Regla funcional:
- los supuestos deben cargarse sobre el escenario activo correcto.

Resultado esperado:
- el motor puede calcular break-even, cash generation, NPV, IRR y comparacion de escenarios.

### Paso 12. Ejecutar `Analysis Workspace`
Este modulo muestra el resultado cuantitativo consolidado.

El usuario puede revisar:
- snapshots de indicadores;
- indicadores por grupos;
- formulas;
- base de origen;
- diccionario de indicadores.

Interpretacion recomendada:
- no leer ratios en aislamiento;
- contrastar liquidez con capital de trabajo y flujo;
- contrastar rentabilidad con costos y financiamiento;
- revisar si la fuente fue `statements`, `movements` o `hybrid`.

Resultado esperado:
- el caso ya tiene una lectura financiera estructurada.

### Paso 13. Revisar `Findings Workspace`
Este modulo transforma indicadores en hallazgos accionables.

Contenido funcional:
- findings generados por reglas;
- severidad;
- dimension financiera;
- evidencia;
- recomendacion;
- agrupacion de recomendaciones;
- referencia de reglas.

Uso recomendado:
- leer primero hallazgos criticos;
- identificar la evidencia financiera de cada hallazgo;
- validar si la recomendacion tiene sentido para el negocio;
- luego pasar al reporte.

Resultado esperado:
- el sistema ya ofrece una narrativa inicial basada en evidencia.

### Paso 14. Preparar y generar el informe en `Report Workspace`
Este modulo compone el entregable final.

El usuario debe:
1. Completar titulo, entidad y periodos analizados.
2. Definir recomendacion final:
   - `approve`
   - `monitor`
   - `restructure`
   - `reject`
   - `request more information`
3. Redactar conclusion general.
4. Registrar hallazgos positivos y de riesgo.
5. Declarar advertencias de validacion.
6. Registrar comentario del analista.
7. Elegir anexos.
8. Marcar el estado del flujo:
   - draft generated
   - reviewed
   - management adjusted
   - approved

Luego puede:
- `Save report draft`;
- `Load backend preview`;
- `Generate archived version`.

Que ocurre al generar:
- se recalcula el dataset del reporte;
- se persisten metricas y hallazgos para trazabilidad;
- se crea una version archivada;
- el reporte queda listado como version historica.

### Paso 15. Consultar `Portfolio`
Este modulo sirve como bandeja principal de trabajo.

Permite:
- listar casos existentes;
- activar rapidamente un caso;
- abrir analisis o reporte de ese caso;
- revisar reportes recientes.

Uso recomendado:
- para retomar trabajo;
- para navegar entre empresas o proyectos;
- para verificar que un reporte ya fue generado.

## 4. Orden recomendado segun tipo de uso

### 4.1 Flujo para empresa existente
1. Login
2. Dashboard
3. Setup
4. Financial Data
5. Statements & Mapping
6. Journal Entries y Movements si aplica
7. Reconciliation
8. Analysis
9. Findings
10. Report Workspace
11. Portfolio

### 4.2 Flujo para proyecto o factibilidad
1. Login
2. Dashboard
3. Setup en modo `project`
4. Financial Data
5. Scenario Builder
6. Assumptions
7. Analysis
8. Findings
9. Report Workspace
10. Portfolio

### 4.3 Flujo para operacion continua
1. Dashboard
2. Accounting Workspace
3. Journal Entries
4. Movements
5. Reconciliation
6. Analysis
7. Findings
8. Report Workspace

## 5. Reglas funcionales de operacion
- No publicar asientos ni movimientos en periodos cerrados.
- No emitir reporte sin revisar al menos reconciliacion, analisis y findings.
- Si se usan movimientos nativos, los reversos deben hacerse con flujo controlado, no borrando informacion.
- Los estados cargados y el mapping deben quedar consistentes antes de interpretar ratios.
- El escenario activo debe ser el correcto antes de guardar supuestos o generar reportes.

## 6. Errores funcionales frecuentes a evitar
- Crear el caso, pero no dejarlo activo antes de ir a otra pantalla.
- Cargar supuestos en un escenario distinto al deseado.
- Generar un reporte sin haber actualizado el draft.
- Analizar saldos sin revisar si la base fue `statements`, `movements` o `hybrid`.
- Interpretar findings sin revisar el analisis subyacente.
- Trabajar con movimientos pendientes y asumir que ya impactan balances definitivos.

## 7. Checklist operativo final
Antes de cerrar un caso o emitir reporte, validar:
- setup completo;
- base financiera definida;
- estados y mapping cargados si aplica;
- periodos correctos;
- asientos y movimientos posteados si aplica;
- conciliacion revisada;
- escenario activo correcto;
- supuestos completos;
- analisis revisado;
- findings revisados;
- draft del reporte completo;
- version archivada generada.
