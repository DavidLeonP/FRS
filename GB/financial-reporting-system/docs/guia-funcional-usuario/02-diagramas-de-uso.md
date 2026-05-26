# Diagramas de Uso

Este archivo contiene diagramas Mermaid para explicar visualmente como debe utilizarse el sistema.

## 1. Flujo funcional general

```mermaid
flowchart TD
    A[Login] --> B[Dashboard]
    B --> C[Setup]
    C --> D[Financial Data]
    D --> E[Statements and Mapping]
    E --> F[Accounting Workspace]
    F --> G[Journal Entries]
    F --> H[Movements]
    G --> I[Reconciliation]
    H --> I
    D --> J[Scenario Builder]
    J --> K[Assumptions]
    I --> L[Analysis]
    K --> L
    L --> M[Findings]
    M --> N[Report Workspace]
    N --> O[Generate Archived Version]
    O --> P[Portfolio]
```

## 2. Flujo para empresa con base historica

```mermaid
flowchart LR
    A[Crear caso empresa] --> B[Cargar base financiera]
    B --> C[Cargar estados]
    C --> D[Mapear cuentas]
    D --> E[Validar y conciliar]
    E --> F[Analisis historico]
    F --> G[Findings]
    G --> H[Reporte ejecutivo]
```

## 3. Flujo para proyecto o factibilidad

```mermaid
flowchart LR
    A[Crear caso proyecto] --> B[Definir escenario base]
    B --> C[Registrar supuestos]
    C --> D[Clonar escenarios]
    D --> E[Comparar escenarios]
    E --> F[Analisis de factibilidad]
    F --> G[Findings]
    G --> H[Reporte y recomendacion]
```

## 4. Ciclo de vida de asientos y movimientos

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Approved: aprobar
    Draft --> Cancelled: cancelar
    Approved --> Posted: postear
    Approved --> Cancelled: cancelar
    Posted --> Reversed: reversar
    Cancelled --> [*]
    Reversed --> [*]
```

## 5. Relacion entre modulos operativos y analiticos

```mermaid
flowchart TB
    subgraph Operacion Contable
        A[Periodos]
        B[Catalogo]
        C[Journal Entries]
        D[Movements]
        E[Reconciliation]
    end

    subgraph Base Analitica
        F[Financial Data]
        G[Statements and Mapping]
        H[Scenarios]
        I[Assumptions]
    end

    subgraph Decision Support
        J[Analysis]
        K[Findings]
        L[Report Workspace]
        M[Portfolio]
    end

    A --> C
    A --> D
    B --> C
    B --> D
    C --> E
    D --> E
    E --> J
    F --> J
    G --> J
    H --> I
    I --> J
    J --> K
    K --> L
    L --> M
```

## 6. Diagrama de decisiones para el usuario

```mermaid
flowchart TD
    A[Inicio del caso] --> B{Tiene estados financieros historicos?}
    B -- Si --> C[Usar Statements and Mapping]
    B -- No --> D{Tiene movimientos nativos?}
    D -- Si --> E[Usar Accounting Workspace y Movements]
    D -- No --> F[Usar Financial Data con captura manual]
    C --> G[Reconciliation]
    E --> G
    F --> H[Assumptions y Analysis]
    G --> H
    H --> I[Findings]
    I --> J[Report Workspace]
    J --> K[Portfolio]
```

## 7. Flujo del reporte

```mermaid
sequenceDiagram
    participant U as Usuario
    participant R as Report Workspace
    participant A as Analytics Backend
    participant F as Findings Backend
    participant S as Storage/Archive
    participant P as Portfolio

    U->>R: Completa draft del reporte
    U->>R: Solicita preview
    R->>A: Solicita resumen analitico
    R->>F: Solicita findings
    A-->>R: Devuelve metricas
    F-->>R: Devuelve hallazgos
    U->>R: Genera version archivada
    R->>S: Guarda dataset del reporte
    R->>P: Registra version
    P-->>U: Reporte visible en portafolio
```

## 8. Recomendacion de lectura de los diagramas
- Usar el diagrama 1 para capacitacion general.
- Usar el diagrama 3 cuando el caso sea de factibilidad.
- Usar el diagrama 4 para control contable y aprobaciones.
- Usar el diagrama 7 cuando se explique el cierre del flujo y la publicacion del reporte.
