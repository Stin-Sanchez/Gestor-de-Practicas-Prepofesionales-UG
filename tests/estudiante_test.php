<?php
// Uso: docker compose exec app php tests/estudiante_test.php
require __DIR__ . '/../vendor/autoload.php';
use App\Controllers\EstudianteController as C;

assert(C::cedulaValida('0924518723'));
assert(!C::cedulaValida('0924518721'));
assert(!C::cedulaValida('abc'));

$ok = ['cedula' => '0924518723', 'nombres' => 'A', 'apellidos' => 'B', 'direccion' => 'X',
    'fechaNacimiento' => '2002-03-14', 'telefono' => '0994567812', 'correoInstitucional' => 'a.b@ug.edu.ec',
    'carreraId' => '2', 'ciudadId' => 1, 'semestre' => '8', 'reqMatricula' => true];
assert(C::validar($ok, $out) === []);
assert($out['carrera_id'] === 2 && $out['semestre'] === 8 && $out['empresa_preferencia_id'] === null);
assert(!array_key_exists('observado', $out));                       // un PUT del formulario no pisa "observado"
C::validar([...$ok, 'observado' => true], $out);
assert($out['observado'] === 1);
assert(isset(C::validar([...$ok, 'carreraId' => ''])['carreraId']));
assert(isset(C::validar([...$ok, 'correoInstitucional' => 'x@gmail.com', 'semestre' => 11])['semestre']));
echo "OK\n";
