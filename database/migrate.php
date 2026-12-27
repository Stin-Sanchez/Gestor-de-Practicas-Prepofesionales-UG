<?php
declare(strict_types=1);
/**
 * Migrador idempotente para PostgreSQL.
 * Permite actualizar un volumen dbdata existente (v1/v2) al esquema 3FN actual sin borrar datos.
 * Uso: docker compose -f compose.yaml exec -T app php database/migrate.php
 */
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

$pdo = Database::pdo();
$pdo->beginTransaction();

try {
    $hasCol = function (string $tabla, string $col) use ($pdo): bool {
        $s = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ? AND column_name = ?");
        $s->execute([$tabla, $col]);
        return (bool) $s->fetchColumn();
    };
    $hasTable = function (string $tabla) use ($pdo): bool {
        $s = $pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = ?");
        $s->execute([$tabla]);
        return (bool) $s->fetchColumn();
    };

    // 1. Tablas maestras paramétricas (si no existen)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS generos (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          nombre VARCHAR(50) NOT NULL UNIQUE,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS jornadas (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          nombre VARCHAR(50) NOT NULL UNIQUE,
          horario VARCHAR(60) NOT NULL DEFAULT '',
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS niveles_academicos (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          numero SMALLINT NOT NULL UNIQUE CHECK (numero > 0),
          nombre VARCHAR(60) NOT NULL UNIQUE,
          etiqueta VARCHAR(80) NOT NULL DEFAULT '',
          habilita_practicas BOOLEAN NOT NULL DEFAULT false,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS requisitos_habilitantes (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          codigo VARCHAR(40) NOT NULL UNIQUE,
          nombre VARCHAR(120) NOT NULL UNIQUE,
          descripcion TEXT NOT NULL DEFAULT '',
          obligatorio BOOLEAN NOT NULL DEFAULT true,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS facultades (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          nombre VARCHAR(100) NOT NULL UNIQUE,
          activa BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS carreras (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          facultad_id SMALLINT NOT NULL REFERENCES facultades(id),
          nombre VARCHAR(100) NOT NULL UNIQUE,
          horas_requeridas SMALLINT NOT NULL DEFAULT 240 CHECK (horas_requeridas > 0),
          activa BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS ciudades (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          nombre VARCHAR(60) NOT NULL UNIQUE,
          activa BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS periodos_academicos (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          codigo VARCHAR(30) NOT NULL UNIQUE,
          nombre VARCHAR(100) NOT NULL,
          fecha_inicio DATE NOT NULL,
          fecha_fin DATE NOT NULL,
          activo BOOLEAN NOT NULL DEFAULT true,
          CHECK (fecha_fin >= fecha_inicio)
        );
        CREATE TABLE IF NOT EXISTS sectores (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          nombre VARCHAR(80) NOT NULL UNIQUE,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS estados_convenio (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          codigo VARCHAR(30) NOT NULL UNIQUE,
          nombre VARCHAR(60) NOT NULL UNIQUE,
          permite_asignacion BOOLEAN NOT NULL DEFAULT true,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS areas (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          nombre VARCHAR(100) NOT NULL UNIQUE,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS modalidades (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          nombre VARCHAR(50) NOT NULL UNIQUE,
          descripcion VARCHAR(120) NOT NULL DEFAULT '',
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS roles (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          codigo VARCHAR(30) NOT NULL UNIQUE,
          nombre VARCHAR(60) NOT NULL UNIQUE,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS usuarios (
          id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          rol_id SMALLINT NOT NULL REFERENCES roles(id),
          correo VARCHAR(120) NOT NULL UNIQUE,
          password_hash VARCHAR(255) NOT NULL,
          nombre_completo VARCHAR(150) NOT NULL,
          activo BOOLEAN NOT NULL DEFAULT true,
          created_at TIMESTAMPTZ NOT NULL DEFAULT now()
        );
        CREATE TABLE IF NOT EXISTS motivos_reasignacion (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          tipo_cambio VARCHAR(20) NOT NULL CHECK (tipo_cambio IN ('empresa','tutor','cancelacion')),
          nombre VARCHAR(150) NOT NULL UNIQUE,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS disposiciones_horas (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          nombre VARCHAR(150) NOT NULL UNIQUE,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS tipos_documento (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          codigo VARCHAR(40) NOT NULL UNIQUE,
          nombre VARCHAR(120) NOT NULL UNIQUE,
          obligatorio BOOLEAN NOT NULL DEFAULT true,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS categorias_plantilla (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          nombre VARCHAR(100) NOT NULL UNIQUE,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS criterios_rubrica (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          tipo_evaluador VARCHAR(20) NOT NULL CHECK (tipo_evaluador IN ('academico','empresarial')),
          nombre VARCHAR(120) NOT NULL,
          peso NUMERIC(5,2) NOT NULL DEFAULT 2.00 CHECK (peso > 0),
          activo BOOLEAN NOT NULL DEFAULT true,
          UNIQUE (tipo_evaluador, nombre)
        );
        CREATE TABLE IF NOT EXISTS tipos_notificacion (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          codigo VARCHAR(40) NOT NULL UNIQUE,
          nombre VARCHAR(100) NOT NULL UNIQUE,
          activo BOOLEAN NOT NULL DEFAULT true
        );
        CREATE TABLE IF NOT EXISTS prioridades (
          id SMALLINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          codigo VARCHAR(30) NOT NULL UNIQUE,
          nombre VARCHAR(60) NOT NULL UNIQUE,
          plazo_horas SMALLINT NOT NULL DEFAULT 72 CHECK (plazo_horas >= 0),
          color_badge VARCHAR(20) NOT NULL DEFAULT 'primary',
          activo BOOLEAN NOT NULL DEFAULT true
        );
    ");

    // 2. Semilla mínima idempotente para catálogos base (necesarios para FKs)
    $pdo->exec("
        INSERT INTO generos (nombre) VALUES ('Femenino'),('Masculino'),('No especifica') ON CONFLICT DO NOTHING;
        INSERT INTO jornadas (nombre, horario) VALUES ('Matutina','07:00 - 13:00'),('Vespertina','13:00 - 18:00'),('Nocturna','18:00 - 22:00') ON CONFLICT DO NOTHING;
        INSERT INTO niveles_academicos (numero, nombre, etiqueta, habilita_practicas) VALUES
          (1,'1er Semestre','Nivel 1',false),(2,'2do Semestre','Nivel 2',false),(3,'3er Semestre','Nivel 3',false),
          (4,'4to Semestre','Nivel 4',false),(5,'5to Semestre','Nivel 5',false),(6,'6to Semestre','Nivel 6 — Prácticas I',true),
          (7,'7mo Semestre','Nivel 7 — Prácticas I',true),(8,'8vo Semestre','Nivel 8 — Prácticas II',true),
          (9,'9no Semestre','Nivel 9 — Prácticas II',true),(10,'10mo Semestre','Nivel 10 — Titulación',true)
          ON CONFLICT DO NOTHING;
        INSERT INTO requisitos_habilitantes (codigo, nombre, descripcion, obligatorio) VALUES
          ('MATRICULA','Matrícula Vigente','Consta formalmente matriculado en el ciclo académico vigente sin adeudos.',true),
          ('CREDITOS','Mínimo de Créditos Aprobados','Cumple con un mínimo del 60% de créditos aprobados de la malla curricular.',true),
          ('SEGURO','Seguro Estudiantil','Póliza universitaria de accidentes personales y cobertura médica vigente.',true),
          ('NO_IMPEDIMENTO','Certificado de No Impedimento','Constancia de no registrar sanciones disciplinarias emitida por Secretaría General.',true)
          ON CONFLICT DO NOTHING;
        INSERT INTO facultades (nombre) VALUES ('Facultad de Ciencias Matemáticas y Físicas'),('Facultad de Ingeniería Industrial'),('Facultad de Ciencias Químicas') ON CONFLICT DO NOTHING;
        INSERT INTO ciudades (nombre) VALUES ('Guayaquil'),('Durán'),('Samborondón'),('Daule'),('Milagro'),('Otro') ON CONFLICT DO NOTHING;
        INSERT INTO periodos_academicos (codigo, nombre, fecha_inicio, fecha_fin, activo) VALUES
          ('2026-2027-CI','2026 - 2027 Ciclo I (Ordinario)','2026-10-01','2027-03-31',true),
          ('2025-2026-CII','2025 - 2026 Ciclo II','2026-04-01','2026-09-15',false)
          ON CONFLICT DO NOTHING;
        INSERT INTO sectores (nombre) VALUES ('Industrial y Manufactura'),('Banca y Finanzas'),('Telecomunicaciones y TI'),('Alimentos y Consumo Masivo'),('Energía y Servicios Públicos') ON CONFLICT DO NOTHING;
        INSERT INTO estados_convenio (codigo, nombre, permite_asignacion) VALUES ('VIGENTE','Convenio Vigente',true),('POR_RENOVAR','Por Renovar',true),('VENCIDO','Convenio Vencido',false) ON CONFLICT DO NOTHING;
        INSERT INTO areas (nombre) VALUES ('Operaciones y Mantenimiento'),('Tecnología e Informática'),('Aseguramiento de Calidad'),('Telecomunicaciones y Redes'),('Seguridad y Salud Ocupacional'),('Planificación y TI') ON CONFLICT DO NOTHING;
        INSERT INTO modalidades (nombre, descripcion) VALUES ('Presencial','Jornada presencial en instalaciones de la empresa'),('Híbrida','Combinación de días presenciales y telepráctica'),('Remota','Telepráctica 100% virtual') ON CONFLICT DO NOTHING;
        INSERT INTO roles (codigo, nombre) VALUES ('admin','Administrador del Sistema'),('coordinador','Coordinador de Prácticas'),('tutor_academico','Tutor Académico UG'),('tutor_empresarial','Tutor Empresarial'),('estudiante','Estudiante') ON CONFLICT DO NOTHING;
        INSERT INTO motivos_reasignacion (tipo_cambio, nombre) VALUES
          ('tutor','Cruce de horarios académicos'),('tutor','Afinidad temática con proyecto de titulación'),
          ('tutor','Licencia médica o académica del docente'),('empresa','Incumplimiento del plan formativo por la entidad receptora'),
          ('cancelacion','Calamidad doméstica o condición médica certificada'),('cancelacion','Renuncia voluntaria justificada')
          ON CONFLICT DO NOTHING;
        INSERT INTO disposiciones_horas (nombre) VALUES ('Convalidación parcial de horas en el siguiente ciclo'),('Anulación total sin penalidad al récord académico') ON CONFLICT DO NOTHING;
        INSERT INTO tipos_documento (codigo, nombre, obligatorio) VALUES
          ('CARTA_ACEPTACION','Carta de Aceptación de la Empresa',true),('CARTA_COMPROMISO','Carta de Compromiso / Convenio Específico UG',true),
          ('INFORME_PARCIAL_1','Informe Parcial 1 (80 Horas)',true),('INFORME_PARCIAL_2','Informe Parcial 2 (160 Horas)',true),
          ('INFORME_FINAL','Informe Final de Prácticas (240 Horas)',true),('RUBRICA_ACAD','Rúbrica de Evaluación Tutor Académico',true),
          ('RUBRICA_EMP','Rúbrica de Evaluación Tutor Empresarial',true)
          ON CONFLICT DO NOTHING;
        INSERT INTO categorias_plantilla (nombre) VALUES ('Inicio de Prácticas'),('Informes y Bitácoras'),('Rúbricas y Evaluaciones'),('Culminación y Certificados') ON CONFLICT DO NOTHING;
        INSERT INTO criterios_rubrica (tipo_evaluador, nombre, peso) VALUES
          ('academico','Puntualidad y asistencia',2.00),('academico','Cumplimiento de actividades',2.00),
          ('academico','Calidad del trabajo',2.00),('academico','Iniciativa y proactividad',2.00),('academico','Trabajo en equipo',2.00),
          ('empresarial','Responsabilidad',2.00),('empresarial','Conocimientos técnicos',2.00),
          ('empresarial','Adaptación al entorno',2.00),('empresarial','Comunicación',2.00),('empresarial','Resolución de problemas',2.00)
          ON CONFLICT DO NOTHING;
        INSERT INTO tipos_notificacion (codigo, nombre) VALUES
          ('ASIGNACION','Asignación nueva'),('POSTULACION','Actualización de postulación'),
          ('DOCUMENTO','Documento pendiente'),('VALIDACION','Validación final / Certificado'),('RECORDATORIO','Recordatorio de horas')
          ON CONFLICT DO NOTHING;
        INSERT INTO prioridades (codigo, nombre, plazo_horas, color_badge) VALUES
          ('alta','Alta — Plazo 24 horas',24,'danger'),('media','Media — Plazo 72 horas',72,'warning'),('baja','Informativa',0,'info')
          ON CONFLICT DO NOTHING;
    ");

    // 3. Actualizar tablas existentes (facultades, carreras, ciudades, empresas) si venían de v1
    if ($hasTable('facultades') && !$hasCol('facultades', 'activa')) {
        $pdo->exec('ALTER TABLE facultades ADD COLUMN activa BOOLEAN NOT NULL DEFAULT true');
    }
    if ($hasTable('carreras')) {
        $pdo->exec('ALTER TABLE carreras ALTER COLUMN nombre TYPE VARCHAR(100)');
        if (!$hasCol('carreras', 'horas_requeridas')) $pdo->exec('ALTER TABLE carreras ADD COLUMN horas_requeridas SMALLINT NOT NULL DEFAULT 240');
        if (!$hasCol('carreras', 'activa')) $pdo->exec('ALTER TABLE carreras ADD COLUMN activa BOOLEAN NOT NULL DEFAULT true');
    }
    if ($hasTable('ciudades')) {
        $pdo->exec('ALTER TABLE ciudades ALTER COLUMN nombre TYPE VARCHAR(60)');
        if (!$hasCol('ciudades', 'activa')) $pdo->exec('ALTER TABLE ciudades ADD COLUMN activa BOOLEAN NOT NULL DEFAULT true');
    }
    if (!$hasTable('empresas')) {
        $pdo->exec("CREATE TABLE empresas (
          id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          sector_id SMALLINT NOT NULL REFERENCES sectores(id),
          ciudad_id SMALLINT NOT NULL REFERENCES ciudades(id),
          estado_convenio_id SMALLINT NOT NULL REFERENCES estados_convenio(id),
          ruc VARCHAR(13) UNIQUE,
          nombre VARCHAR(120) NOT NULL UNIQUE,
          direccion VARCHAR(200) NOT NULL DEFAULT '',
          convenio_fecha_fin DATE,
          activa BOOLEAN NOT NULL DEFAULT true
        )");
    } else {
        $pdo->exec('ALTER TABLE empresas ALTER COLUMN nombre TYPE VARCHAR(120)');
        if (!$hasCol('empresas', 'sector_id')) $pdo->exec('ALTER TABLE empresas ADD COLUMN sector_id SMALLINT NOT NULL DEFAULT 1 REFERENCES sectores(id)');
        if (!$hasCol('empresas', 'ciudad_id')) $pdo->exec('ALTER TABLE empresas ADD COLUMN ciudad_id SMALLINT NOT NULL DEFAULT 1 REFERENCES ciudades(id)');
        if (!$hasCol('empresas', 'estado_convenio_id')) $pdo->exec('ALTER TABLE empresas ADD COLUMN estado_convenio_id SMALLINT NOT NULL DEFAULT 1 REFERENCES estados_convenio(id)');
        if (!$hasCol('empresas', 'ruc')) $pdo->exec('ALTER TABLE empresas ADD COLUMN ruc VARCHAR(13) UNIQUE');
        if (!$hasCol('empresas', 'direccion')) $pdo->exec("ALTER TABLE empresas ADD COLUMN direccion VARCHAR(200) NOT NULL DEFAULT ''");
        if (!$hasCol('empresas', 'convenio_fecha_fin')) $pdo->exec('ALTER TABLE empresas ADD COLUMN convenio_fecha_fin DATE');
        if (!$hasCol('empresas', 'activa')) $pdo->exec('ALTER TABLE empresas ADD COLUMN activa BOOLEAN NOT NULL DEFAULT true');
    }

    // 4. Tutores
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tutores_academicos (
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
        CREATE TABLE IF NOT EXISTS tutores_empresariales (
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
    ");
    if ((int) $pdo->query('SELECT COUNT(*) FROM tutores_academicos')->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO tutores_academicos (facultad_id, cedula, nombres, apellidos, titulo, correo, telefono, cupo_maximo) VALUES
          (1,'0911223344','Roberto Carlos','Mendoza Viteri','Mgs.','roberto.mendozav@ug.edu.ec','0991002001',12),
          (1,'0911223355','Patricia Elena','Andrade Cárdenas','Mgs.','patricia.andradec@ug.edu.ec','0991002002',10),
          (2,'0911223366','Washington Oswaldo','Guadamud Vera','Ph.D.','washington.guadamudv@ug.edu.ec','0991002003',10),
          (3,'0911223377','Mónica Elizabeth','Zambrano Romero','Ph.D.','monica.zambranor@ug.edu.ec','0991002004',10)
          ON CONFLICT DO NOTHING");
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM tutores_empresariales')->fetchColumn() === 0 && (int) $pdo->query('SELECT COUNT(*) FROM empresas')->fetchColumn() > 0) {
        $empId = (int) $pdo->query('SELECT id FROM empresas ORDER BY id LIMIT 1')->fetchColumn();
        $pdo->prepare("INSERT INTO tutores_empresariales (empresa_id, nombres, apellidos, cargo, correo, telefono) VALUES (?, 'Tutor', 'Empresarial', 'Supervisor de Prácticas', 'tutor.empresa@ug.edu.ec', '0992001001') ON CONFLICT DO NOTHING")->execute([$empId]);
    }

    // 5. Migrar tabla estudiantes (si venía de v1 sin nivel_id / estudiante_requisitos)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS estudiantes (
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
        CREATE TABLE IF NOT EXISTS estudiante_requisitos (
          estudiante_id INT NOT NULL REFERENCES estudiantes(id) ON DELETE CASCADE,
          requisito_id SMALLINT NOT NULL REFERENCES requisitos_habilitantes(id),
          cumplido BOOLEAN NOT NULL DEFAULT false,
          verificado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
          PRIMARY KEY (estudiante_id, requisito_id)
        );
    ");
    if ($hasTable('estudiantes') && !$hasCol('estudiantes', 'nivel_id')) {
        $pdo->exec('ALTER TABLE estudiantes ADD COLUMN IF NOT EXISTS usuario_id INT UNIQUE REFERENCES usuarios(id)');
        $pdo->exec('ALTER TABLE estudiantes ADD COLUMN IF NOT EXISTS genero_id SMALLINT REFERENCES generos(id)');
        $pdo->exec('ALTER TABLE estudiantes ADD COLUMN IF NOT EXISTS nivel_id SMALLINT REFERENCES niveles_academicos(id)');
        $pdo->exec('ALTER TABLE estudiantes ADD COLUMN IF NOT EXISTS jornada_id SMALLINT REFERENCES jornadas(id)');

        if ($hasCol('estudiantes', 'genero')) {
            $pdo->exec('UPDATE estudiantes e SET genero_id = g.id FROM generos g WHERE g.nombre = e.genero');
        }
        if ($hasCol('estudiantes', 'semestre')) {
            $pdo->exec('UPDATE estudiantes e SET nivel_id = n.id FROM niveles_academicos n WHERE n.numero = e.semestre');
        }
        if ($hasCol('estudiantes', 'jornada')) {
            $pdo->exec('UPDATE estudiantes e SET jornada_id = j.id FROM jornadas j WHERE j.nombre = e.jornada');
        }
        $pdo->exec('UPDATE estudiantes SET nivel_id = COALESCE(nivel_id, 1), jornada_id = COALESCE(jornada_id, 3)');
        $pdo->exec('ALTER TABLE estudiantes ALTER COLUMN nivel_id SET NOT NULL, ALTER COLUMN jornada_id SET NOT NULL');

        $reqMap = [
            'req_matricula' => 'MATRICULA',
            'req_creditos' => 'CREDITOS',
            'req_seguro' => 'SEGURO',
            'req_impedimento' => 'NO_IMPEDIMENTO',
        ];
        foreach ($reqMap as $col => $cod) {
            if ($hasCol('estudiantes', $col)) {
                $pdo->exec("INSERT INTO estudiante_requisitos (estudiante_id, requisito_id, cumplido)
                    SELECT e.id, rh.id, true FROM estudiantes e JOIN requisitos_habilitantes rh ON rh.codigo = '$cod'
                    WHERE e.$col = true ON CONFLICT DO NOTHING");
                $pdo->exec("ALTER TABLE estudiantes DROP COLUMN $col");
            }
        }
        foreach (['genero', 'semestre', 'jornada'] as $oldCol) {
            if ($hasCol('estudiantes', $oldCol)) $pdo->exec("ALTER TABLE estudiantes DROP COLUMN $oldCol");
        }
        $pdo->exec('CREATE INDEX IF NOT EXISTS estudiantes_nivel_id_idx ON estudiantes (nivel_id)');
    }

    // 6. Vacantes, postulaciones, asignaciones, registros_horas y reasignaciones
    if ($hasTable('vacantes') && !$hasCol('vacantes', 'area_id')) {
        // Si existía un borrador v2 sin 3FN ni asignaciones, actualizar a 3FN
        $pdo->exec('ALTER TABLE vacantes ADD COLUMN IF NOT EXISTS area_id SMALLINT REFERENCES areas(id)');
        $pdo->exec('ALTER TABLE vacantes ADD COLUMN IF NOT EXISTS modalidad_id SMALLINT REFERENCES modalidades(id)');
        $pdo->exec('ALTER TABLE vacantes ADD COLUMN IF NOT EXISTS periodo_id SMALLINT REFERENCES periodos_academicos(id)');
        $pdo->exec('ALTER TABLE vacantes ADD COLUMN IF NOT EXISTS tutor_empresarial_id INT REFERENCES tutores_empresariales(id)');
        $pdo->exec('UPDATE vacantes SET area_id = COALESCE(area_id, 1), modalidad_id = COALESCE(modalidad_id, 1), periodo_id = COALESCE(periodo_id, 1), tutor_empresarial_id = COALESCE(tutor_empresarial_id, (SELECT id FROM tutores_empresariales ORDER BY id LIMIT 1))');
        $pdo->exec('ALTER TABLE vacantes ALTER COLUMN area_id SET NOT NULL, ALTER COLUMN modalidad_id SET NOT NULL, ALTER COLUMN periodo_id SET NOT NULL, ALTER COLUMN tutor_empresarial_id SET NOT NULL');
        foreach (['area', 'carreras_afines', 'modalidad', 'tutor_empresarial', 'requisitos'] as $oldCol) {
            if ($hasCol('vacantes', $oldCol)) $pdo->exec("ALTER TABLE vacantes DROP COLUMN $oldCol");
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS vacantes (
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
        CREATE TABLE IF NOT EXISTS vacante_carreras (
          vacante_id INT NOT NULL REFERENCES vacantes(id) ON DELETE CASCADE,
          carrera_id SMALLINT NOT NULL REFERENCES carreras(id),
          PRIMARY KEY (vacante_id, carrera_id)
        );
        CREATE TABLE IF NOT EXISTS vacante_requisitos (
          id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          vacante_id INT NOT NULL REFERENCES vacantes(id) ON DELETE CASCADE,
          orden SMALLINT NOT NULL DEFAULT 1,
          descripcion VARCHAR(250) NOT NULL
        );
        CREATE TABLE IF NOT EXISTS postulaciones (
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
        CREATE UNIQUE INDEX IF NOT EXISTS postulaciones_activas_unq ON postulaciones (estudiante_id, vacante_id) WHERE estado IN ('Pendiente','Aprobada');

        CREATE TABLE IF NOT EXISTS asignaciones (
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
        CREATE UNIQUE INDEX IF NOT EXISTS asignaciones_activas_unq ON asignaciones (estudiante_id) WHERE estado IN ('Pendiente','En Progreso');

        CREATE TABLE IF NOT EXISTS registros_horas (
          id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
          asignacion_id INT NOT NULL REFERENCES asignaciones(id) ON DELETE CASCADE,
          fecha DATE NOT NULL DEFAULT CURRENT_DATE,
          horas NUMERIC(5,2) NOT NULL CHECK (horas > 0 AND horas <= 240),
          actividad VARCHAR(300) NOT NULL DEFAULT '',
          estado VARCHAR(12) NOT NULL DEFAULT 'Aprobado' CHECK (estado IN ('Pendiente','Aprobado','Rechazado')),
          observacion TEXT NOT NULL DEFAULT '',
          created_at TIMESTAMPTZ NOT NULL DEFAULT now()
        );

        CREATE TABLE IF NOT EXISTS reasignaciones (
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
    ");

    $pdo->commit();
    echo "Migración 3FN verificada/aplicada OK\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'Error en migración: ' . $e->getMessage() . "\n");
    exit(1);
}
