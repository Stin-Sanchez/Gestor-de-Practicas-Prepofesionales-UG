-- =====================================================================
-- Esquema en 3FN — Sistema de Gestión de Prácticas Preprofesionales UG
-- Cero catálogos quemados en código: todo catálogo vive en tablas maestras.
-- =====================================================================

-- 1. MAESTROS PARAMÉTRICOS Y ACADÉMICOS
CREATE TABLE generos (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL UNIQUE,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE jornadas (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL UNIQUE,
  horario VARCHAR(60) NOT NULL DEFAULT '',
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE niveles_academicos (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  numero SMALLINT NOT NULL UNIQUE CHECK (numero > 0),
  nombre VARCHAR(60) NOT NULL UNIQUE,
  etiqueta VARCHAR(80) NOT NULL DEFAULT '',
  habilita_practicas BOOLEAN NOT NULL DEFAULT false,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE requisitos_habilitantes (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  codigo VARCHAR(40) NOT NULL UNIQUE,
  nombre VARCHAR(120) NOT NULL UNIQUE,
  descripcion TEXT NOT NULL DEFAULT '',
  obligatorio BOOLEAN NOT NULL DEFAULT true,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE facultades (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE,
  activa BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE carreras (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  facultad_id SMALLINT NOT NULL REFERENCES facultades(id),
  nombre VARCHAR(100) NOT NULL UNIQUE,
  horas_requeridas SMALLINT NOT NULL DEFAULT 240 CHECK (horas_requeridas > 0),
  activa BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE ciudades (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  activa BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE periodos_academicos (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  nombre VARCHAR(100) NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT true,
  CHECK (fecha_fin >= fecha_inicio)
);

-- 2. MAESTROS EMPRESARIALES Y OFERTA
CREATE TABLE sectores (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE estados_convenio (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  permite_asignacion BOOLEAN NOT NULL DEFAULT true,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE empresas (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  sector_id SMALLINT NOT NULL REFERENCES sectores(id),
  ciudad_id SMALLINT NOT NULL REFERENCES ciudades(id),
  estado_convenio_id SMALLINT NOT NULL REFERENCES estados_convenio(id),
  ruc VARCHAR(13) UNIQUE,
  nombre VARCHAR(120) NOT NULL UNIQUE,
  direccion VARCHAR(200) NOT NULL DEFAULT '',
  convenio_fecha_fin DATE,
  activa BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE areas (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE modalidades (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL UNIQUE,
  descripcion VARCHAR(120) NOT NULL DEFAULT '',
  activo BOOLEAN NOT NULL DEFAULT true
);

-- 3. MAESTROS DE SEGURIDAD Y ACTORES
CREATE TABLE roles (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE usuarios (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  rol_id SMALLINT NOT NULL REFERENCES roles(id),
  correo VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  nombre_completo VARCHAR(150) NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT true,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE tutores_academicos (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  usuario_id INT UNIQUE REFERENCES usuarios(id),
  facultad_id SMALLINT NOT NULL REFERENCES facultades(id),
  cedula CHAR(10) NOT NULL UNIQUE,
  nombres VARCHAR(100) NOT NULL,
  apellidos VARCHAR(100) NOT NULL,
  titulo VARCHAR(60) NOT NULL DEFAULT '',
  correo VARCHAR(120) NOT NULL UNIQUE,
  telefono CHAR(10) NOT NULL,
  cupo_maximo SMALLINT NOT NULL DEFAULT 10 CHECK (cupo_maximo > 0),
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE tutores_empresariales (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  usuario_id INT UNIQUE REFERENCES usuarios(id),
  empresa_id INT NOT NULL REFERENCES empresas(id),
  nombres VARCHAR(100) NOT NULL,
  apellidos VARCHAR(100) NOT NULL,
  cargo VARCHAR(120) NOT NULL,
  correo VARCHAR(120) NOT NULL UNIQUE,
  telefono CHAR(10) NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT true
);

-- 4. MAESTROS DE REASIGNACIÓN, DOCUMENTOS, EVALUACIONES Y NOTIFICACIONES
CREATE TABLE motivos_reasignacion (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tipo_cambio VARCHAR(20) NOT NULL CHECK (tipo_cambio IN ('empresa','tutor','cancelacion')),
  nombre VARCHAR(150) NOT NULL UNIQUE,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE disposiciones_horas (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL UNIQUE,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE tipos_documento (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  codigo VARCHAR(40) NOT NULL UNIQUE,
  nombre VARCHAR(120) NOT NULL UNIQUE,
  obligatorio BOOLEAN NOT NULL DEFAULT true,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE categorias_plantilla (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE criterios_rubrica (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tipo_evaluador VARCHAR(20) NOT NULL CHECK (tipo_evaluador IN ('academico','empresarial')),
  nombre VARCHAR(120) NOT NULL,
  peso NUMERIC(5,2) NOT NULL DEFAULT 2.00 CHECK (peso > 0),
  activo BOOLEAN NOT NULL DEFAULT true,
  UNIQUE (tipo_evaluador, nombre)
);

CREATE TABLE tipos_notificacion (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  codigo VARCHAR(40) NOT NULL UNIQUE,
  nombre VARCHAR(100) NOT NULL UNIQUE,
  activo BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE prioridades (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  plazo_horas SMALLINT NOT NULL DEFAULT 72 CHECK (plazo_horas >= 0),
  color_badge VARCHAR(20) NOT NULL DEFAULT 'primary',
  activo BOOLEAN NOT NULL DEFAULT true
);

-- 5. ESTUDIANTES Y REQUISITOS (3FN)
-- La facultad se obtiene por carrera_id -> carreras.facultad_id; estado_requisitos se calcula desde estudiante_requisitos.
CREATE TABLE estudiantes (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  usuario_id INT UNIQUE REFERENCES usuarios(id),
  cedula CHAR(10) NOT NULL UNIQUE,
  nombres VARCHAR(100) NOT NULL,
  apellidos VARCHAR(100) NOT NULL,
  fecha_nacimiento DATE NOT NULL,
  telefono CHAR(10) NOT NULL,
  genero_id SMALLINT REFERENCES generos(id),
  direccion VARCHAR(200) NOT NULL,
  ciudad_id SMALLINT NOT NULL REFERENCES ciudades(id),
  correo_institucional VARCHAR(120) NOT NULL UNIQUE,
  carrera_id SMALLINT NOT NULL REFERENCES carreras(id),
  nivel_id SMALLINT NOT NULL REFERENCES niveles_academicos(id),
  jornada_id SMALLINT NOT NULL REFERENCES jornadas(id),
  creditos_aprobados SMALLINT NOT NULL DEFAULT 0 CHECK (creditos_aprobados BETWEEN 0 AND 100),
  empresa_preferencia_id INT REFERENCES empresas(id),
  observado BOOLEAN NOT NULL DEFAULT false,
  estado VARCHAR(8) NOT NULL DEFAULT 'Activo' CHECK (estado IN ('Activo','Inactivo')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX ON estudiantes (carrera_id);
CREATE INDEX ON estudiantes (nivel_id);
CREATE INDEX ON estudiantes (estado);

CREATE TABLE estudiante_requisitos (
  estudiante_id INT NOT NULL REFERENCES estudiantes(id) ON DELETE CASCADE,
  requisito_id SMALLINT NOT NULL REFERENCES requisitos_habilitantes(id),
  cumplido BOOLEAN NOT NULL DEFAULT false,
  verificado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
  PRIMARY KEY (estudiante_id, requisito_id)
);

-- 6. VACANTES Y POSTULACIONES (3FN estricta: sin listas concatenadas)
CREATE TABLE vacantes (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  empresa_id INT NOT NULL REFERENCES empresas(id),
  area_id SMALLINT NOT NULL REFERENCES areas(id),
  modalidad_id SMALLINT NOT NULL REFERENCES modalidades(id),
  periodo_id SMALLINT NOT NULL REFERENCES periodos_academicos(id),
  tutor_empresarial_id INT NOT NULL REFERENCES tutores_empresariales(id),
  cargo VARCHAR(150) NOT NULL,
  ubicacion VARCHAR(200) NOT NULL,
  cupos SMALLINT NOT NULL CHECK (cupos >= 0),
  fecha_limite DATE NOT NULL,
  activa BOOLEAN NOT NULL DEFAULT true,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX ON vacantes (empresa_id);
CREATE INDEX ON vacantes (area_id);
CREATE INDEX ON vacantes (periodo_id);

CREATE TABLE vacante_carreras (
  vacante_id INT NOT NULL REFERENCES vacantes(id) ON DELETE CASCADE,
  carrera_id SMALLINT NOT NULL REFERENCES carreras(id),
  PRIMARY KEY (vacante_id, carrera_id)
);

CREATE TABLE vacante_requisitos (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  vacante_id INT NOT NULL REFERENCES vacantes(id) ON DELETE CASCADE,
  orden SMALLINT NOT NULL DEFAULT 1,
  descripcion VARCHAR(250) NOT NULL
);

CREATE TABLE postulaciones (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  estudiante_id INT NOT NULL REFERENCES estudiantes(id),
  vacante_id INT NOT NULL REFERENCES vacantes(id),
  telefono_contacto CHAR(10) NOT NULL,
  carta_motivacion TEXT NOT NULL DEFAULT '',
  cv_nombre VARCHAR(180) NOT NULL,
  cv_ruta VARCHAR(255) NOT NULL DEFAULT '',
  estado VARCHAR(12) NOT NULL DEFAULT 'Pendiente' CHECK (estado IN ('Pendiente','Aprobada','Rechazada','Cancelada')),
  observacion TEXT NOT NULL DEFAULT '',
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX ON postulaciones (estudiante_id);
CREATE INDEX ON postulaciones (vacante_id);
CREATE UNIQUE INDEX postulaciones_activas_unq ON postulaciones (estudiante_id, vacante_id) WHERE estado IN ('Pendiente','Aprobada');

-- 7. ASIGNACIONES, REGISTRO DE HORAS Y REASIGNACIONES (3FN)
CREATE TABLE asignaciones (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  estudiante_id INT NOT NULL REFERENCES estudiantes(id),
  postulacion_id INT UNIQUE REFERENCES postulaciones(id),
  empresa_id INT NOT NULL REFERENCES empresas(id),
  vacante_id INT REFERENCES vacantes(id),
  periodo_id SMALLINT NOT NULL REFERENCES periodos_academicos(id),
  modalidad_id SMALLINT NOT NULL REFERENCES modalidades(id),
  tutor_academico_id INT NOT NULL REFERENCES tutores_academicos(id),
  tutor_empresarial_id INT NOT NULL REFERENCES tutores_empresariales(id),
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NOT NULL,
  horas_requeridas SMALLINT NOT NULL DEFAULT 240 CHECK (horas_requeridas BETWEEN 40 AND 1000),
  observaciones TEXT NOT NULL DEFAULT '',
  estado VARCHAR(15) NOT NULL DEFAULT 'En Progreso' CHECK (estado IN ('Pendiente','En Progreso','Completada','Cancelada')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  CHECK (fecha_fin >= fecha_inicio)
);
CREATE INDEX ON asignaciones (empresa_id);
CREATE INDEX ON asignaciones (tutor_academico_id);
CREATE INDEX ON asignaciones (estado);
CREATE UNIQUE INDEX asignaciones_activas_unq ON asignaciones (estudiante_id) WHERE estado IN ('Pendiente','En Progreso');

CREATE TABLE registros_horas (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  asignacion_id INT NOT NULL REFERENCES asignaciones(id) ON DELETE CASCADE,
  fecha DATE NOT NULL DEFAULT CURRENT_DATE,
  horas NUMERIC(5,2) NOT NULL CHECK (horas > 0 AND horas <= 240),
  actividad VARCHAR(300) NOT NULL DEFAULT '',
  estado VARCHAR(12) NOT NULL DEFAULT 'Aprobado' CHECK (estado IN ('Pendiente','Aprobado','Rechazado')),
  observacion TEXT NOT NULL DEFAULT '',
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX ON registros_horas (asignacion_id);

CREATE TABLE reasignaciones (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  asignacion_id INT NOT NULL REFERENCES asignaciones(id),
  tipo_cambio VARCHAR(15) NOT NULL CHECK (tipo_cambio IN ('empresa','tutor','cancelacion')),
  motivo_id SMALLINT REFERENCES motivos_reasignacion(id),
  disposicion_horas_id SMALLINT REFERENCES disposiciones_horas(id),
  empresa_anterior_id INT REFERENCES empresas(id),
  empresa_nueva_id INT REFERENCES empresas(id),
  tutor_academico_anterior_id INT REFERENCES tutores_academicos(id),
  tutor_academico_nuevo_id INT REFERENCES tutores_academicos(id),
  tutor_empresarial_anterior_id INT REFERENCES tutores_empresariales(id),
  tutor_empresarial_nuevo_id INT REFERENCES tutores_empresariales(id),
  area_nueva_id SMALLINT REFERENCES areas(id),
  modalidad_nueva_id SMALLINT REFERENCES modalidades(id),
  detalle_motivo TEXT NOT NULL,
  evidencia_nombre VARCHAR(180) NOT NULL DEFAULT '',
  evidencia_ruta VARCHAR(255) NOT NULL DEFAULT '',
  estado VARCHAR(12) NOT NULL DEFAULT 'Pendiente' CHECK (estado IN ('Pendiente','Aprobado','Rechazado')),
  observacion_revision TEXT NOT NULL DEFAULT '',
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX ON reasignaciones (asignacion_id);
CREATE INDEX ON reasignaciones (estado);
