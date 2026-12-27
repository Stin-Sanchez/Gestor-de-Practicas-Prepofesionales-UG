# Modelo de Datos en 3FN y Mapa de Menús (Cero Datos por Base)

Este documento define el modelo entidad-relación completo del **Sistema de Gestión de Prácticas Preprofesionales (UG)** en **Tercera Forma Normal (3FN)** y la regla operativa obligatoria:

> **Regla de operación:** Ningún registro maestro, catálogo ni dato operativo se inserta manualmente en la base de datos. **Toda entidad tiene su pantalla CRUD en el sistema** (los `seeds.sql` solo sirven para entorno inicial de desarrollo/pruebas).

---

## 1. Brechas detectadas respecto a 3FN y Menús

| Elemento actual | Problema detectado | Corrección en este modelo |
| :--- | :--- | :--- |
| `vacantes.area` (`VARCHAR`) | Texto repetido (dependencia / redundancia). | Extraído a maestro `areas` (`area_id` FK). |
| `vacantes.carreras_afines` (`VARCHAR`) | Lista separada por `/` (viola **1FN**). | Tabla puente `vacante_carreras (vacante_id, carrera_id)`. |
| `vacantes.tutor_empresarial` (`VARCHAR`) | Texto libre sin entidad normalizada. | Maestro `tutores_empresariales` (`tutor_empresarial_id` FK). |
| `vacantes.requisitos` (`TEXT` con `\n`) | Atributo multivaluado (viola **1FN**). | Tabla hija `vacante_requisitos (id, vacante_id, descripcion, orden)`. |
| `facultades`, `carreras`, `ciudades`, `empresas` | Existen en `schema.sql`, pero **sin menú CRUD** en UI. | Se integran al menú **Maestros**. |
| `periodos_academicos`, `sectores`, `tutores_academicos`, `roles`, `usuarios` | Quemados en `<select>` de HTML. | Pasan a tablas maestras en PostgreSQL con CRUD en **Maestros**. |

---

## 2. Diagrama Entidad-Relación (3FN)

```mermaid
erDiagram
    %% ===== MAESTROS DE SEGURIDAD Y ACTORES =====
    ROLES {
        smallint id PK
        varchar codigo UK
        varchar nombre UK
    }
    USUARIOS {
        int id PK
        smallint rol_id FK
        varchar correo UK
        varchar password_hash
        varchar nombre_completo
        boolean activo
    }

    %% ===== MAESTROS ACADÉMICOS Y GEOGRÁFICOS =====
    FACULTADES {
        smallint id PK
        varchar nombre UK
        boolean activa
    }
    CARRERAS {
        smallint id PK
        smallint facultad_id FK
        varchar nombre UK
        smallint horas_requeridas
        boolean activa
    }
    CIUDADES {
        smallint id PK
        varchar nombre UK
        boolean activa
    }
    PERIODOS_ACADEMICOS {
        smallint id PK
        varchar codigo UK
        varchar nombre
        date fecha_inicio
        date fecha_fin
        boolean activo
    }

    %% ===== MAESTROS EMPRESARIALES Y TUTORES =====
    SECTORES {
        smallint id PK
        varchar nombre UK
        boolean activo
    }
    EMPRESAS {
        int id PK
        smallint sector_id FK
        smallint ciudad_id FK
        varchar ruc UK
        varchar nombre UK
        varchar direccion
        varchar convenio_estado
        date convenio_fecha_fin
        boolean activa
    }
    AREAS {
        smallint id PK
        varchar nombre UK
        boolean activa
    }
    TUTORES_ACADEMICOS {
        int id PK
        int usuario_id FK
        smallint facultad_id FK
        char cedula UK
        varchar nombres
        varchar apellidos
        varchar titulo
        varchar correo UK
        char telefono
        boolean activo
    }
    TUTORES_EMPRESARIALES {
        int id PK
        int usuario_id FK
        int empresa_id FK
        varchar nombres
        varchar apellidos
        varchar cargo
        varchar correo UK
        char telefono
        boolean activo
    }

    %% ===== MÓDULO ESTUDIANTES Y POSTULACIONES =====
    ESTUDIANTES {
        int id PK
        int usuario_id FK
        smallint ciudad_id FK
        smallint carrera_id FK
        int empresa_preferencia_id FK
        char cedula UK
        varchar nombres
        varchar apellidos
        date fecha_nacimiento
        char telefono
        varchar genero
        varchar direccion
        varchar correo_institucional UK
        smallint semestre
        varchar jornada
        smallint creditos_aprobados
        boolean req_matricula
        boolean req_creditos
        boolean req_seguro
        boolean req_impedimento
        boolean observado
        varchar estado
    }
    VACANTES {
        int id PK
        int empresa_id FK
        smallint area_id FK
        smallint periodo_id FK
        int tutor_empresarial_id FK
        varchar cargo
        varchar ubicacion
        varchar modalidad
        smallint cupos
        date fecha_limite
        boolean activa
    }
    VACANTE_CARRERAS {
        int vacante_id PK
        smallint carrera_id PK
    }
    VACANTE_REQUISITOS {
        int id PK
        int vacante_id FK
        smallint orden
        varchar descripcion
    }
    POSTULACIONES {
        int id PK
        int estudiante_id FK
        int vacante_id FK
        char telefono_contacto
        text carta_motivacion
        varchar cv_nombre
        varchar cv_ruta
        varchar estado
        text observacion
        timestamptz created_at
    }

    %% ===== MÓDULO ASIGNACIÓN Y SEGUIMIENTO =====
    ASIGNACIONES {
        int id PK
        int estudiante_id FK
        int postulacion_id FK
        int empresa_id FK
        int vacante_id FK
        smallint periodo_id FK
        int tutor_academico_id FK
        int tutor_empresarial_id FK
        date fecha_inicio
        date fecha_fin
        smallint horas_requeridas
        text observaciones
        varchar estado
    }
    REGISTROS_HORAS {
        int id PK
        int asignacion_id FK
        date fecha
        numeric horas
        varchar actividad
        varchar estado
        varchar observacion
    }
    REASIGNACIONES {
        int id PK
        int asignacion_id FK
        varchar tipo_cambio
        int empresa_anterior_id FK
        int empresa_nueva_id FK
        int tutor_academico_anterior_id FK
        int tutor_academico_nuevo_id FK
        int tutor_empresarial_nuevo_id FK
        smallint area_nueva_id FK
        text motivo
        varchar evidencia_ruta
        varchar estado
        int revisado_por_id FK
    }

    %% ===== MÓDULO EVALUACIONES Y DOCUMENTOS =====
    PLANTILLAS_DOCUMENTOS {
        int id PK
        varchar codigo UK
        varchar nombre
        varchar categoria
        varchar formato
        varchar archivo_ruta
        boolean activa
    }
    DOCUMENTOS {
        int id PK
        int asignacion_id FK
        varchar tipo_documento
        varchar archivo_nombre
        varchar archivo_ruta
        varchar estado_validacion
        text observacion
    }
    EVALUACIONES {
        int id PK
        int asignacion_id FK
        int evaluador_usuario_id FK
        varchar tipo_evaluador
        numeric puntaje_total
        text observaciones
        date fecha
    }
    EVALUACION_DETALLES {
        int id PK
        int evaluacion_id FK
        varchar criterio
        numeric puntaje
    }

    %% ===== MÓDULO VALIDACIÓN, CERTIFICADOS Y NOTIFICACIONES =====
    VALIDACIONES_FINALES {
        int id PK
        int asignacion_id UK
        int coordinador_id FK
        boolean chk_horas
        boolean chk_eval_academica
        boolean chk_eval_empresarial
        boolean chk_documentacion
        boolean chk_informe
        varchar estado
        text observaciones
        timestamptz fecha_validacion
    }
    CERTIFICADOS {
        int id PK
        int validacion_id UK
        varchar codigo_verificacion UK
        smallint horas_certificadas
        date fecha_emision
        varchar archivo_pdf_ruta
        int emitido_por_id FK
    }
    NOTIFICACIONES {
        int id PK
        int usuario_destino_id FK
        int remitente_id FK
        varchar tipo
        varchar prioridad
        varchar asunto
        text mensaje
        boolean leida
        boolean correo_enviado
        text correo_error
        timestamptz created_at
    }
    PREFERENCIAS_NOTIFICACION {
        int usuario_id PK
        boolean correo_postulaciones
        boolean correo_documentos
        boolean correo_validaciones
        boolean resumen_diario
    }

    %% ===== RELACIONES =====
    ROLES ||--o{ USUARIOS : "tiene"
    USUARIOS ||--o| ESTUDIANTES : "autentica"
    USUARIOS ||--o| TUTORES_ACADEMICOS : "autentica"
    USUARIOS ||--o| TUTORES_EMPRESARIALES : "autentica"

    FACULTADES ||--o{ CARRERAS : "agrupa"
    FACULTADES ||--o{ TUTORES_ACADEMICOS : "adscribe"
    CIUDADES ||--o{ ESTUDIANTES : "reside"
    CARRERAS ||--o{ ESTUDIANTES : "cursa"
    EMPRESAS ||--o{ ESTUDIANTES : "preferencia"

    SECTORES ||--o{ EMPRESAS : "clasifica"
    CIUDADES ||--o{ EMPRESAS : "ubica"
    EMPRESAS ||--o{ TUTORES_EMPRESARIALES : "designa"
    EMPRESAS ||--o{ VACANTES : "oferta"
    AREAS ||--o{ VACANTES : "categoriza"
    PERIODOS_ACADEMICOS ||--o{ VACANTES : "vigente_en"
    TUTORES_EMPRESARIALES ||--o{ VACANTES : "supervisa"

    VACANTES ||--o{ VACANTE_CARRERAS : "aplica_a"
    CARRERAS ||--o{ VACANTE_CARRERAS : "habilita"
    VACANTES ||--o{ VACANTE_REQUISITOS : "exige"

    ESTUDIANTES ||--o{ POSTULACIONES : "registra"
    VACANTES ||--o{ POSTULACIONES : "recibe"

    ESTUDIANTES ||--o{ ASIGNACIONES : "ejecuta"
    POSTULACIONES ||--o| ASIGNACIONES : "genera"
    EMPRESAS ||--o{ ASIGNACIONES : "recibe"
    VACANTES ||--o{ ASIGNACIONES : "cubre"
    PERIODOS_ACADEMICOS ||--o{ ASIGNACIONES : "pertenece"
    TUTORES_ACADEMICOS ||--o{ ASIGNACIONES : "asesora"
    TUTORES_EMPRESARIALES ||--o{ ASIGNACIONES : "supervisa"

    ASIGNACIONES ||--o{ REGISTROS_HORAS : "reporta"
    ASIGNACIONES ||--o{ REASIGNACIONES : "tramita"
    ASIGNACIONES ||--o{ DOCUMENTOS : "respalda"
    ASIGNACIONES ||--o{ EVALUACIONES : "califica"
    EVALUACIONES ||--o{ EVALUACION_DETALLES : "detalla"

    ASIGNACIONES ||--o| VALIDACIONES_FINALES : "culmina_en"
    VALIDACIONES_FINALES ||--o| CERTIFICADOS : "emite"

    USUARIOS ||--o{ NOTIFICACIONES : "recibe"
    USUARIOS ||--o| PREFERENCIAS_NOTIFICACION : "configura"
```

---

## 3. Verificación de 3FN (Por qué no hay redundancias)

1. **1FN (Atomicidad):**
   - No existen listas concatenadas (`carreras_afines` pasa a `vacante_carreras`, `requisitos` pasa a `vacante_requisitos`, criterios de rúbrica a `evaluacion_detalles`).
2. **2FN (Dependencia funcional completa):**
   - Las tablas asociativas (`vacante_carreras`) tienen clave primaria compuesta `(vacante_id, carrera_id)` sin atributos parciales.
3. **3FN (Sin dependencias transitivas):**
   - `estudiantes` **no guarda** `facultad_id` ni `estado_requisitos` en físico: la facultad sale por `carrera_id -> carreras.facultad_id`, y `estado_requisitos` se calcula desde los flags `req_*` + `observado`.
   - `vacantes` **no guarda** nombre de empresa, sector ni datos del tutor: todo sale por `empresa_id`, `area_id`, `periodo_id` y `tutor_empresarial_id`.
   - `asignaciones` **no duplica** carrera, facultad ni datos del estudiante/empresa: los obtiene por `estudiante_id`, `empresa_id`, `tutor_academico_id` y `tutor_empresarial_id`.
   - `certificados` **no duplica** nombres, cédula, empresa, tutor ni período: referencia `validacion_id -> asignaciones`.

---

## 4. Menú de Maestros y Cobertura Total de Pantallas

Ninguna tabla se alimenta por SQL en operación. Cada tabla pertenece a un módulo del menú en el sidebar ([layout.js](file:///D:/DOCUMENTACION%20UG/7%20SEMESTRE/DESARROLLO%20WEB/PRACTICAS/gestion-practicas/assets/js/layout.js)):

### A. Nuevo Menú: **Maestros** (Configuración y Catálogos)

| Submenú en Sidebar | Página sugerida | Tablas que administra (CRUD completo) | API REST |
| :--- | :--- | :--- | :--- |
| **Catálogos Académicos** | `pages/maestros-academicos.html` | `facultades`, `carreras`, `ciudades`, `periodos_academicos` | `/api/maestros/facultades`, `/api/maestros/carreras`, `/api/maestros/ciudades`, `/api/maestros/periodos` |
| **Empresas y Tutores Emp.** | `pages/maestros-empresas.html` | `sectores`, `empresas`, `tutores_empresariales` | `/api/maestros/sectores`, `/api/maestros/empresas`, `/api/maestros/tutores-empresariales` |
| **Tutores Académicos** | `pages/maestros-tutores.html` | `tutores_academicos` | `/api/maestros/tutores-academicos` |
| **Vacantes y Áreas** | `pages/maestros-vacantes.html` | `areas`, `vacantes`, `vacante_carreras`, `vacante_requisitos` | `/api/maestros/areas`, `/api/vacantes` (`POST/PUT/PATCH/DELETE`) |
| **Usuarios y Roles** | `pages/maestros-usuarios.html` | `roles` (consulta/gestión) y `usuarios` (alta, rol, activación, reseteo clave) | `/api/maestros/usuarios`, `/api/maestros/roles` |

### B. Menús Operativos (Transaccionales)

| Módulo / Menú | Página | Tablas que lee / escribe |
| :--- | :--- | :--- |
| **Estudiantes → Registro / Listado** | `estudiantes-registro.html`, `estudiantes-listado.html` | `estudiantes` (ya implementado; lee catálogos de Maestros) |
| **Estudiantes → Postulación a Vacantes** | `estudiantes-postulacion.html` | Lee `vacantes`, escribe/cancela `postulaciones` (+ revisión coordinador) |
| **Asignación → Asignar Empresa / Tutor** | `asignacion-asignar.html` | Lee `estudiantes`, `postulaciones`, `empresas`, `tutores_*`, escribe `asignaciones` |
| **Asignación → Estado de Práctica** | `asignacion-estado.html` | `asignaciones`, `registros_horas` |
| **Asignación → Cambios y Reasignaciones** | `asignacion-reasignacion.html` | `reasignaciones` (y actualiza `asignaciones` al aprobar) |
| **Reportes → Dashboard / Carrera / Empresa / Estudiante / Exportar** | `reportes-*.html` | Consultas agregadas en 3FN sobre `estudiantes`, `asignaciones`, `empresas`, `carreras`, `registros_horas`, `evaluaciones` |
| **Validación → Validación Final** | `validacion-final.html` | `validaciones_finales` |
| **Certificados** | `certificados.html` | `certificados` |
| **Notificaciones** | `notificaciones.html` | `notificaciones`, `preferencias_notificacion` |
| **Evaluaciones y Documentos** *(Módulo compañero)* | `evaluaciones-*.html`, `informes-gestion.html`, `documentos-carga.html`, `plantillas-descargables.html` | `evaluaciones`, `evaluacion_detalles`, `documentos`, `plantillas_documentos` |
