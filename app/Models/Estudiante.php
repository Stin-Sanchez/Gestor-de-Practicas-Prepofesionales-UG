<?php
declare(strict_types=1);
namespace App\Models;

final class Estudiante
{
    /** Campo JSON escribible => columna. */
    public const CAMPOS = [
        'cedula' => 'cedula', 'nombres' => 'nombres', 'apellidos' => 'apellidos',
        'fechaNacimiento' => 'fecha_nacimiento', 'telefono' => 'telefono', 'genero' => 'genero',
        'direccion' => 'direccion', 'ciudadId' => 'ciudad_id', 'correoInstitucional' => 'correo_institucional',
        'carreraId' => 'carrera_id', 'semestre' => 'semestre', 'jornada' => 'jornada',
        'creditosAprobados' => 'creditos_aprobados', 'empresaPreferenciaId' => 'empresa_preferencia_id',
        'reqMatricula' => 'req_matricula', 'reqCreditos' => 'req_creditos', 'reqSeguro' => 'req_seguro',
        'reqImpedimento' => 'req_impedimento', 'observado' => 'observado',
    ];
}
