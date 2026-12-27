<?php
// Uso: docker compose exec app php tests/maestro_test.php
require __DIR__ . '/../vendor/autoload.php';
use App\Controllers\{MaestroController as M, VacanteController as V};

assert(M::validar('generos', ['nombre' => 'No binario'], false, $out) === []);
assert($out['nombre'] === 'No binario');
assert(isset(M::validar('periodos', ['codigo' => 'P1', 'nombre' => 'P1', 'fechaInicio' => '2027-05-01', 'fechaFin' => '2027-01-01'])['fechaFin']));
assert(isset(M::validar('tutores_academicos', ['facultadId' => 1, 'cedula' => '123', 'nombres' => 'A', 'apellidos' => 'B', 'correo' => 'a@ug.edu.ec', 'telefono' => '0991112233', 'cupoMaximo' => 5])['cedula']));
assert(M::validar('usuarios', ['rolId' => 1, 'nombreCompleto' => 'Admin', 'correo' => 'a@ug.edu.ec'], true, $uOut) === []);
assert(!array_key_exists('password_hash', $uOut));

$vac = [
    'empresaId' => 1, 'areaId' => 1, 'modalidadId' => 1, 'periodoId' => 1, 'tutorEmpresarialId' => 1,
    'cargo' => 'Pasante TI', 'ubicacion' => 'Guayaquil', 'cupos' => 2, 'fechaLimite' => '2027-03-01',
    'carreraIds' => [1, 2], 'requisitos' => "Req 1\nReq 2",
];
assert(V::validar($vac, $vOut, $cIds, $reqs) === []);
assert($cIds === [1, 2] && count($reqs) === 2);
assert(isset(V::validar([...$vac, 'carreraIds' => []])['carreraIds']));
echo "OK\n";
