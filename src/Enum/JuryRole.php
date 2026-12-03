<?php

namespace App\Enum;

enum JuryRole: string
{
    case PRESIDENT = 'president';
    case RAPPORTEUR = 'rapporteur';
    case EXAMINER = 'examiner';
    case ACADEMIC_SUPERVISOR = 'academic_supervisor';
    case COMPANY_SUPERVISOR = 'company_supervisor';

    public function label(): string
    {
        return match ($this) {
            self::PRESIDENT => 'Président',
            self::RAPPORTEUR => 'Rapporteur',
            self::EXAMINER => 'Examinateur',
            self::ACADEMIC_SUPERVISOR => 'Encadrant académique',
            self::COMPANY_SUPERVISOR => 'Encadrant entreprise',
        };
    }
}
