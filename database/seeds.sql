INSERT INTO facultades (nombre) VALUES
 ('Facultad de Ciencias Matemáticas y Físicas'),('Facultad de Ingeniería Industrial'),('Facultad de Ciencias Químicas');
INSERT INTO carreras (facultad_id, nombre) VALUES
 (1,'Ing. en Sistemas Computacionales'),(1,'Ing. en Software'),(1,'Ing. Civil'),(2,'Ing. Industrial'),(3,'Ing. Química');
INSERT INTO ciudades (nombre) VALUES ('Guayaquil'),('Durán'),('Samborondón'),('Daule'),('Milagro'),('Otro');
INSERT INTO empresas (nombre) VALUES
 ('Holcim Ecuador'),('Pronaca'),('Nestlé Ecuador'),('Corporación Nacional de Telecomunicaciones (CNT)'),
 ('Corporación Nacional de Electricidad (CNEL)'),('Banco Pichincha');

INSERT INTO estudiantes (cedula,nombres,apellidos,fecha_nacimiento,telefono,genero,direccion,ciudad_id,correo_institucional,carrera_id,semestre,jornada,creditos_aprobados,empresa_preferencia_id,req_matricula,req_creditos,req_seguro,req_impedimento) VALUES
('0924518723','María Fernanda','López Mendoza','2002-03-14','0994567812','Femenino','Cdla. Kennedy Norte, Mz. 12',1,'maria.lopezm@ug.edu.ec',2,8,'Nocturna',72,4,true,true,true,true),
('0912345675','Carlos Andrés','Pérez Vera','2001-07-02','0987654321','Masculino','Av. Barcelona 450',1,'carlos.perezv@ug.edu.ec',1,7,'Vespertina',65,2,true,true,false,true),
('0922334453','Ana Lucía','Torres Gómez','2002-11-23','0991112233','Femenino','Ciudadela Samanes 3',1,'ana.torresg@ug.edu.ec',4,9,'Matutina',88,1,true,true,true,true);
