-- Carga inicial de desarrollo/pruebas. En operación todo se administra desde el menú Maestros.

INSERT INTO generos (nombre) VALUES ('Femenino'),('Masculino'),('No especifica');

INSERT INTO jornadas (nombre, horario) VALUES
 ('Matutina','07:00 - 13:00'),('Vespertina','13:00 - 18:00'),('Nocturna','18:00 - 22:00');

INSERT INTO niveles_academicos (numero, nombre, etiqueta, habilita_practicas) VALUES
 (1,'1er Semestre','Nivel 1',false),(2,'2do Semestre','Nivel 2',false),(3,'3er Semestre','Nivel 3',false),
 (4,'4to Semestre','Nivel 4',false),(5,'5to Semestre','Nivel 5',false),(6,'6to Semestre','Nivel 6 — Prácticas I',true),
 (7,'7mo Semestre','Nivel 7 — Prácticas I',true),(8,'8vo Semestre','Nivel 8 — Prácticas II',true),
 (9,'9no Semestre','Nivel 9 — Prácticas II',true),(10,'10mo Semestre','Nivel 10 — Titulación',true);

INSERT INTO requisitos_habilitantes (codigo, nombre, descripcion, obligatorio) VALUES
 ('MATRICULA','Matrícula Vigente','Consta formalmente matriculado en el ciclo académico vigente sin adeudos.',true),
 ('CREDITOS','Mínimo de Créditos Aprobados','Cumple con un mínimo del 60% de créditos aprobados de la malla curricular.',true),
 ('SEGURO','Seguro Estudiantil','Póliza universitaria de accidentes personales y cobertura médica vigente.',true),
 ('NO_IMPEDIMENTO','Certificado de No Impedimento','Constancia de no registrar sanciones disciplinarias emitida por Secretaría General.',true);

INSERT INTO facultades (nombre) VALUES
 ('Facultad de Ciencias Matemáticas y Físicas'),
 ('Facultad de Ingeniería Industrial'),
 ('Facultad de Ciencias Químicas');

INSERT INTO carreras (facultad_id, nombre, horas_requeridas) VALUES
 (1,'Ing. en Sistemas Computacionales',240),
 (1,'Ing. en Software',240),
 (1,'Ing. Civil',240),
 (2,'Ing. Industrial',240),
 (3,'Ing. Química',240);

INSERT INTO ciudades (nombre) VALUES ('Guayaquil'),('Durán'),('Samborondón'),('Daule'),('Milagro'),('Otro');

INSERT INTO periodos_academicos (codigo, nombre, fecha_inicio, fecha_fin, activo) VALUES
 ('2026-2027-CI','2026 - 2027 Ciclo I (Ordinario)','2026-10-01','2027-03-31',true),
 ('2025-2026-CII','2025 - 2026 Ciclo II','2026-04-01','2026-09-15',false);

INSERT INTO sectores (nombre) VALUES
 ('Industrial y Manufactura'),('Banca y Finanzas'),('Telecomunicaciones y TI'),('Alimentos y Consumo Masivo'),('Energía y Servicios Públicos');

INSERT INTO estados_convenio (codigo, nombre, permite_asignacion) VALUES
 ('VIGENTE','Convenio Vigente',true),('POR_RENOVAR','Por Renovar',true),('VENCIDO','Convenio Vencido',false);

INSERT INTO empresas (sector_id, ciudad_id, estado_convenio_id, ruc, nombre, direccion, convenio_fecha_fin) VALUES
 (1,1,1,'0990004196001','Holcim Ecuador','Av. Barcelona, Planta San Eduardo','2027-12-31'),
 (4,1,1,'1790319857001','Pronaca','Km 16.5 Vía a Daule','2027-10-31'),
 (4,1,1,'1790016144001','Nestlé Ecuador','Av. Domingo Comín y Callejón 44','2027-11-30'),
 (3,1,1,'1768152560001','Corporación Nacional de Telecomunicaciones (CNT)','Av. Malecón Simón Bolívar y P. Ycaza','2027-09-30'),
 (5,1,1,'0968599020001','Corporación Nacional de Electricidad (CNEL)','Cdla. Garzota, Av. Guillermo Pareja Rolando','2027-08-31'),
 (2,1,1,'1790010937001','Banco Pichincha','Centro Empresarial Colón, Av. Rodrigo Chávez','2027-12-31');

INSERT INTO areas (nombre) VALUES
 ('Operaciones y Mantenimiento'),('Tecnología e Informática'),('Aseguramiento de Calidad'),
 ('Telecomunicaciones y Redes'),('Seguridad y Salud Ocupacional'),('Planificación y TI');

INSERT INTO modalidades (nombre, descripcion) VALUES
 ('Presencial','Jornada presencial en instalaciones de la empresa'),
 ('Híbrida','Combinación de días presenciales y telepráctica'),
 ('Remota','Telepráctica 100% virtual');

INSERT INTO roles (codigo, nombre) VALUES
 ('admin','Administrador del Sistema'),
 ('coordinador','Coordinador de Prácticas'),
 ('tutor_academico','Tutor Académico UG'),
 ('tutor_empresarial','Tutor Empresarial'),
 ('estudiante','Estudiante');

-- Clave inicial de ejemplo: Ug2026* (solo desarrollo)
INSERT INTO usuarios (rol_id, correo, password_hash, nombre_completo) VALUES
 (2,'stin.sanchezm@ug.edu.ec','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Stin Sánchez Mosquera'),
 (3,'roberto.mendozav@ug.edu.ec','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Ing. Roberto Carlos Mendoza Viteri');

INSERT INTO tutores_academicos (usuario_id, facultad_id, cedula, nombres, apellidos, titulo, correo, telefono, cupo_maximo) VALUES
 (2,1,'0911223344','Roberto Carlos','Mendoza Viteri','Mgs.','roberto.mendozav@ug.edu.ec','0991002001',12),
 (NULL,1,'0911223355','Patricia Elena','Andrade Cárdenas','Mgs.','patricia.andradec@ug.edu.ec','0991002002',10),
 (NULL,2,'0911223366','Washington Oswaldo','Guadamud Vera','Ph.D.','washington.guadamudv@ug.edu.ec','0991002003',10),
 (NULL,3,'0911223377','Mónica Elizabeth','Zambrano Romero','Ph.D.','monica.zambranor@ug.edu.ec','0991002004',10);

INSERT INTO tutores_empresariales (empresa_id, nombres, apellidos, cargo, correo, telefono) VALUES
 (1,'Carlos Andrés','Moreira Salas','Jefe de Automatización','cmoreira@holcim.com.ec','0992001001'),
 (6,'María Fernanda','López Cevallos','Líder Frontend TI','mlopez@pichincha.com','0992001002'),
 (2,'Roberto Xavier','Mendoza Vera','Supervisor de Calidad','rmendoza@pronaca.com','0992001003'),
 (4,'Diana Patricia','Villacreses Ortiz','Directora de Infraestructura','dvillacreses@cnt.gob.ec','0992001004'),
 (3,'Gabriel Alejandro','Castro Pinos','Coordinador SST','gcastro@nestle.com.ec','0992001005'),
 (5,'Patricia Elena','Zambrano Loor','Líder de Datos TI','pzambrano@cnel.gob.ec','0992001006');

INSERT INTO motivos_reasignacion (tipo_cambio, nombre) VALUES
 ('tutor','Cruce de horarios académicos'),
 ('tutor','Afinidad temática con proyecto de titulación'),
 ('tutor','Licencia médica o académica del docente'),
 ('empresa','Incumplimiento del plan formativo por la entidad receptora'),
 ('cancelacion','Calamidad doméstica o condición médica certificada'),
 ('cancelacion','Renuncia voluntaria justificada');

INSERT INTO disposiciones_horas (nombre) VALUES
 ('Convalidación parcial de horas en el siguiente ciclo'),
 ('Anulación total sin penalidad al récord académico');

INSERT INTO tipos_documento (codigo, nombre, obligatorio) VALUES
 ('CARTA_ACEPTACION','Carta de Aceptación de la Empresa',true),
 ('CARTA_COMPROMISO','Carta de Compromiso / Convenio Específico UG',true),
 ('INFORME_PARCIAL_1','Informe Parcial 1 (80 Horas)',true),
 ('INFORME_PARCIAL_2','Informe Parcial 2 (160 Horas)',true),
 ('INFORME_FINAL','Informe Final de Prácticas (240 Horas)',true),
 ('RUBRICA_ACAD','Rúbrica de Evaluación Tutor Académico',true),
 ('RUBRICA_EMP','Rúbrica de Evaluación Tutor Empresarial',true);

INSERT INTO categorias_plantilla (nombre) VALUES
 ('Inicio de Prácticas'),('Informes y Bitácoras'),('Rúbricas y Evaluaciones'),('Culminación y Certificados');

INSERT INTO criterios_rubrica (tipo_evaluador, nombre, peso) VALUES
 ('academico','Puntualidad y asistencia',2.00),('academico','Cumplimiento de actividades',2.00),
 ('academico','Calidad del trabajo',2.00),('academico','Iniciativa y proactividad',2.00),('academico','Trabajo en equipo',2.00),
 ('empresarial','Responsabilidad',2.00),('empresarial','Conocimientos técnicos',2.00),
 ('empresarial','Adaptación al entorno',2.00),('empresarial','Comunicación',2.00),('empresarial','Resolución de problemas',2.00);

INSERT INTO tipos_notificacion (codigo, nombre) VALUES
 ('ASIGNACION','Asignación nueva'),('POSTULACION','Actualización de postulación'),
 ('DOCUMENTO','Documento pendiente'),('VALIDACION','Validación final / Certificado'),('RECORDATORIO','Recordatorio de horas');

INSERT INTO prioridades (codigo, nombre, plazo_horas, color_badge) VALUES
 ('alta','Alta — Plazo 24 horas',24,'danger'),('media','Media — Plazo 72 horas',72,'warning'),('baja','Informativa',0,'info');

-- Estudiantes semilla (3FN)
INSERT INTO estudiantes (cedula,nombres,apellidos,fecha_nacimiento,telefono,genero_id,direccion,ciudad_id,correo_institucional,carrera_id,nivel_id,jornada_id,creditos_aprobados,empresa_preferencia_id) VALUES
 ('0924518723','María Fernanda','López Mendoza','2002-03-14','0994567812',1,'Cdla. Kennedy Norte, Mz. 12',1,'maria.lopezm@ug.edu.ec',2,8,3,72,4),
 ('0912345675','Carlos Andrés','Pérez Vera','2001-07-02','0987654321',2,'Av. Barcelona 450',1,'carlos.perezv@ug.edu.ec',1,7,2,65,2),
 ('0922334453','Ana Lucía','Torres Gómez','2002-11-23','0991112233',1,'Ciudadela Samanes 3',1,'ana.torresg@ug.edu.ec',4,9,1,88,1);

INSERT INTO estudiante_requisitos (estudiante_id, requisito_id, cumplido) VALUES
 (1,1,true),(1,2,true),(1,3,true),(1,4,true),
 (2,1,true),(2,2,true),(2,3,false),(2,4,true),
 (3,1,true),(3,2,true),(3,3,true),(3,4,true);

-- Vacantes semilla (3FN)
INSERT INTO vacantes (empresa_id, area_id, modalidad_id, periodo_id, tutor_empresarial_id, cargo, ubicacion, cupos, fecha_limite) VALUES
 (1,1,1,1,1,'Pasante de Automatización y Control Industrial','Planta San Eduardo, Av. Barcelona, Guayaquil',3,'2027-02-28'),
 (6,2,2,1,2,'Desarrollador Junior Frontend (Prácticas)','Centro Empresarial Colón, Av. Rodrigo Chávez, Guayaquil',2,'2027-02-28'),
 (2,3,1,1,3,'Asistente Técnico de Calidad y Procesos','Km 16.5 Vía a Daule, Complejo Industrial, Guayaquil',4,'2027-03-15'),
 (4,4,1,1,4,'Pasante de Soporte de Redes e Infraestructura','Edificio CNT, Av. Malecón Simón Bolívar y P. Ycaza, Guayaquil',2,'2027-03-10'),
 (3,5,1,1,5,'Practicante de Seguridad Industrial y Ambiente','Fábrica Sur, Av. Domingo Comín y Callejón 44, Guayaquil',1,'2027-03-20'),
 (5,6,1,1,6,'Analista de Datos y Sistemas de Distribución','Cdla. Garzota, Av. Guillermo Pareja Rolando, Guayaquil',3,'2027-03-18');

INSERT INTO vacante_carreras (vacante_id, carrera_id) VALUES
 (1,4),(1,1),
 (2,2),(2,1),
 (3,5),(3,4),
 (4,1),(4,2),
 (5,4),(5,5),
 (6,2),(6,1);

INSERT INTO vacante_requisitos (vacante_id, orden, descripcion) VALUES
 (1,1,'Estudiantes de 7mo semestre en adelante.'),(1,2,'Manejo básico de PLC (Siemens) y sistemas SCADA.'),(1,3,'Disponibilidad de 6 horas diarias presenciales.'),(1,4,'Promedio ponderado mínimo de 8.0/10.'),
 (2,1,'Cursando 6to semestre o superior.'),(2,2,'Conocimientos en HTML5, CSS3, JavaScript y Git.'),(2,3,'Comprensión de diseño responsivo y consumo de APIs.'),(2,4,'Modalidad híbrida (2 días presencial, 3 remoto).'),
 (3,1,'Estudiante activo de 7mo semestre en adelante.'),(3,2,'Conocimientos de BPM, sistema HACCP y normas ISO 9001.'),(3,3,'Capacidad para muestreo de laboratorio y reportes.'),(3,4,'Disponibilidad de horario matutino presencial.'),
 (4,1,'Estudiante de 6to a 9no semestre de carrera afín.'),(4,2,'Fundamentos de redes TCP/IP, switches y enrutadores.'),(4,3,'Conocimientos básicos en diagnóstico de fibra óptica.'),(4,4,'Trabajo en equipo y vocación de servicio técnico.'),
 (5,1,'Estudiante de 7mo semestre en adelante.'),(5,2,'Conocimientos de normativas ISO 45001 e ISO 14001.'),(5,3,'Manejo de matrices de riesgos laborales e inspecciones.'),(5,4,'Dominio intermedio de Excel y paquetes de análisis.'),
 (6,1,'Estudiante de 8vo semestre o egresado no graduado.'),(6,2,'Consultas en SQL (PostgreSQL / Oracle) y modelado de datos.'),(6,3,'Familiaridad con Python para análisis de datos o Power BI.'),(6,4,'Capacidad analítica para resolución de incidencias en red.');

INSERT INTO postulaciones (estudiante_id,vacante_id,telefono_contacto,carta_motivacion,cv_nombre,estado,observacion) VALUES
 (1,2,'0994567812','Interés en desarrollo frontend y APIs REST.','CV_Maria_Lopez.pdf','Aprobada','Postulación aprobada por Talento Humano. Convenio y carta de compromiso listos para inicio.'),
 (1,4,'0994567812','Experiencia académica en redes TCP/IP.','CV_Maria_Lopez.pdf','Pendiente','En validación de requisitos por parte del área de Redes.'),
 (3,3,'0991112233','Formación en gestión de calidad ISO 9001.','CV_Ana_Torres.pdf','Rechazada','Los cupos para el turno matutino fueron cubiertos en la convocatoria previa.');

INSERT INTO asignaciones (estudiante_id,postulacion_id,empresa_id,vacante_id,periodo_id,modalidad_id,tutor_academico_id,tutor_empresarial_id,fecha_inicio,fecha_fin,horas_requeridas,observaciones,estado) VALUES
 (1,1,6,2,1,2,1,2,'2026-11-15','2027-02-28',240,'Asignación en área de desarrollo frontend híbrido.','En Progreso'),
 (3,NULL,1,1,1,1,3,1,'2026-10-01','2027-01-31',240,'Práctica industrial presencial en Planta San Eduardo.','En Progreso');

INSERT INTO registros_horas (asignacion_id,fecha,horas,actividad,estado) VALUES
 (1,'2026-12-10',120,'Desarrollo de componentes UI y consumo de API REST','Aprobado'),
 (1,'2026-12-20',60,'Pruebas unitarias e integración de formularios','Aprobado'),
 (2,'2026-12-15',108,'Levantamiento de procesos de control y automatización','Aprobado');

INSERT INTO reasignaciones (asignacion_id,tipo_cambio,motivo_id,tutor_academico_anterior_id,tutor_academico_nuevo_id,detalle_motivo,evidencia_nombre,estado,observacion_revision) VALUES
 (1,'tutor',1,1,2,'Incompatibilidad entre el turno vespertino de la empresa y el horario de tutoría académica asignado inicialmente.','Horario_Lopez_MF.pdf','Pendiente','');
