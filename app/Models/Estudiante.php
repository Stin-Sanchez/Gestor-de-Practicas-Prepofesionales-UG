<?php
declare(strict_types=1);
namespace App\Models;

final class Estudiante
{
    /** Campo JSON escribible => columna en 3FN. */
    public const CAMPOS = [
        'cedula' => 'cedula',
        'nombres' => 'nombres',
        'apellidos' => 'apellidos',
        'fechaNacimiento' => 'fecha_nacimiento',
        'telefono' => 'telefono',
        'generoId' => 'genero_id',
        'direccion' => 'direccion',
        'ciudadId' => 'ciudad_id',
        'correoInstitucional' => 'correo_institucional',
        'carreraId' => 'carrera_id',
        'nivelId' => 'nivel_id',
        'jornadaId' => 'jornada_id',
        'creditosAprobados' => 'creditos_aprobados',
        'empresaPreferenciaId' => 'empresa_preferencia_id',
        'observado' => 'observado',
    ];
}
