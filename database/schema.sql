-- Catálogos (3FN): cada dato vive en un solo lugar y se referencia por FK.
CREATE TABLE facultades (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE
);
CREATE TABLE carreras (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  facultad_id SMALLINT NOT NULL REFERENCES facultades(id),
  nombre VARCHAR(80) NOT NULL UNIQUE
);
CREATE TABLE ciudades (
  id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL UNIQUE
);
CREATE TABLE empresas (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE
);

-- La facultad se obtiene por carrera; estado_requisitos se calcula (ver Estudiante::BASE).
CREATE TABLE estudiantes (
  id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  cedula CHAR(10) NOT NULL UNIQUE,
  nombres VARCHAR(100) NOT NULL,
  apellidos VARCHAR(100) NOT NULL,
  fecha_nacimiento DATE NOT NULL,
  telefono CHAR(10) NOT NULL,
  genero VARCHAR(15) CHECK (genero IN ('Femenino','Masculino','No especifica')),
  direccion VARCHAR(200) NOT NULL,
  ciudad_id SMALLINT NOT NULL REFERENCES ciudades(id),
  correo_institucional VARCHAR(120) NOT NULL UNIQUE,
  carrera_id SMALLINT NOT NULL REFERENCES carreras(id),
  semestre SMALLINT NOT NULL CHECK (semestre BETWEEN 1 AND 10),
  jornada VARCHAR(12) NOT NULL DEFAULT 'Nocturna' CHECK (jornada IN ('Matutina','Vespertina','Nocturna')),
  creditos_aprobados SMALLINT NOT NULL DEFAULT 0 CHECK (creditos_aprobados BETWEEN 0 AND 100),
  empresa_preferencia_id INT REFERENCES empresas(id),
  req_matricula BOOLEAN NOT NULL DEFAULT false,
  req_creditos BOOLEAN NOT NULL DEFAULT false,
  req_seguro BOOLEAN NOT NULL DEFAULT false,
  req_impedimento BOOLEAN NOT NULL DEFAULT false,
  observado BOOLEAN NOT NULL DEFAULT false,
  estado VARCHAR(8) NOT NULL DEFAULT 'Activo' CHECK (estado IN ('Activo','Inactivo')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX ON estudiantes (carrera_id);
CREATE INDEX ON estudiantes (semestre);
CREATE INDEX ON estudiantes (estado);
