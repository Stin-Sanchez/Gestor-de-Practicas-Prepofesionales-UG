<?php
// Uso: docker compose exec app php tests/estudiante_test.php
require __DIR__ . '/../vendor/autoload.php';
use App\Controllers\EstudianteController as C;

assert(C::cedulaValida('0924518723'));
assert(!C::cedulaValida('0924518721'));
assert(!C::cedulaValida('abc'));

$ok = [
    'cedula' => '0924518723', 'nombres' => 'A', 'apellidos' => 'B', 'direccion' => 'X',
    'fechaNacimiento' => '2002-03-14', 'telefono' => '0994567812', 'correoInstitucional' => 'a.b@ug.edu.ec',
    'carreraId' => '2', 'ciudadId' => 1, 'nivelId' => '8', 'jornadaId' => '3',
    'requisitosCumplidos' => [1, 2, 3, 4],
];
assert(C::validar($ok, $out, $reqs) === []);
assert($out['carrera_id'] === 2 && $out['nivel_id'] === 8 && $out['jornada_id'] === 3 && $out['empresa_preferencia_id'] === null);
assert($reqs === [1, 2, 3, 4]);
assert(!array_key_exists('observado', $out));
C::validar([...$ok, 'observado' => true], $out, $reqs);
assert($out['observado'] === 1);
assert(isset(C::validar([...$ok, 'carreraId' => ''])['carreraId']));
assert(isset(C::validar([...$ok, 'nivelId' => ''])['nivelId']));
assert(isset(C::validar([...$ok, 'correoInstitucional' => 'x@gmail.com'])['correoInstitucional']));
echo "OK\n";
