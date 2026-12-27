<?php
// Uso: docker compose exec app php tests/postulacion_test.php
require __DIR__ . '/../vendor/autoload.php';
use App\Controllers\PostulacionController as P;

$tmp = tempnam(sys_get_temp_dir(), 'cv_');
file_put_contents($tmp, "%PDF-1.4\n%test\n");
$okFile = ['error' => UPLOAD_ERR_OK, 'size' => 1024, 'name' => 'cv_juan.pdf', 'tmp_name' => $tmp];
$ok = ['estudianteId' => '1', 'vacanteId' => '2', 'telefonoContacto' => '0994567812', 'compromiso' => '1'];

assert(P::validar($ok, $okFile, $out) === []);
assert($out['estudiante_id'] === 1 && $out['vacante_id'] === 2 && $out['cv_nombre'] === 'cv_juan.pdf');

assert(isset(P::validar([...$ok, 'telefonoContacto' => '123'], $okFile)['telefonoContacto']));
assert(isset(P::validar([...$ok, 'compromiso' => '0'], $okFile)['compromiso']));
assert(isset(P::validar($ok, ['error' => UPLOAD_ERR_NO_FILE])['curriculum']));
assert(isset(P::validar($ok, [...$okFile, 'name' => 'cv.docx'])['curriculum']));

$badTmp = tempnam(sys_get_temp_dir(), 'bad_');
file_put_contents($badTmp, 'NOTAPDF');
assert(isset(P::validar($ok, [...$okFile, 'tmp_name' => $badTmp])['curriculum']));

@unlink($tmp);
@unlink($badTmp);
echo "OK\n";
