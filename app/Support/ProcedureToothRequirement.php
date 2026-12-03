<?php

namespace App\Support;

use App\Models\Procedure;

class ProcedureToothRequirement
{
    public static function requiresTooth(Procedure|string|null $procedure): bool
    {
        $name = $procedure instanceof Procedure
            ? $procedure->procedure_name
            : (string) $procedure;

        $name = mb_strtolower(trim($name));

        if ($name === '' || self::isConsultation($procedure)) {
            return false;
        }

        foreach ([
            'tooth',
            'extraction',
            'filling',
            'root canal',
            'crown',
            'veneer',
            'implant',
        ] as $keyword) {
            if (str_contains($name, $keyword)) {
                return true;
            }
        }

        return false;
    }

    public static function isConsultation(Procedure|string|null $procedure): bool
    {
        $name = $procedure instanceof Procedure
            ? $procedure->procedure_name
            : (string) $procedure;

        return str_contains(mb_strtolower(trim($name)), 'consult');
    }
}
