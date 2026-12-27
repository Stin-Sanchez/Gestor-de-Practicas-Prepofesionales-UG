<?php
// Uso: docker compose exec app php tests/asignacion_test.php
require __DIR__ . '/../vendor/autoload.php';
use App\Controllers\{AsignacionController as A, ReasignacionController as R};

$okAsig = [
    'estudianteId' => 1, 'empresaId' => 6, 'periodoId' => 1, 'modalidadId' => 2,
    'tutorAcademicoId' => 1, 'tutorEmpresarialId' => 2,
    'fechaInicio' => '2026-11-15', 'fechaFin' => '2027-02-28', 'horasRequeridas' => 240,
];
assert(A::validar($okAsig, $out) === []);
assert($out['estudiante_id'] === 1 && $out['horas_requeridas'] === 240);
assert(isset(A::validar([...$okAsig, 'fechaFin' => '2026-10-01'])['fechaFin']));
assert(A::validarAvance(['horas' => 20, 'actividad' => 'API'], $h, $act, $obs, $est) === [] && $h === 20.0);
assert(isset(A::validarAvance(['horas' => 0])['horas']));

$tmp = tempnam(sys_get_temp_dir(), 'ev_');
file_put_contents($tmp, "%PDF-1.4\n");
$okFile = ['error' => UPLOAD_ERR_OK, 'size' => 2048, 'name' => 'oficio.pdf', 'tmp_name' => $tmp];
$okReas = [
    'asignacionId' => 1, 'tipoCambio' => 'tutor', 'tutorAcademicoNuevoId' => 2, 'motivoId' => 1,
    'detalleMotivo' => 'Incompatibilidad de horarios laborales y tutoría semanal.', 'declaracion' => '1',
];
assert(R::validar($okReas, $okFile, $rOut) === []);
assert($rOut['tipo_cambio'] === 'tutor' && $rOut['tutor_academico_nuevo_id'] === 2);
assert(isset(R::validar([...$okReas, 'tipoCambio' => 'empresa'], $okFile)['empresaNuevaId']));
assert(isset(R::validar([...$okReas, 'detalleMotivo' => 'corto'], $okFile)['detalleMotivo']));
@unlink($tmp);
echo "OK\n";
