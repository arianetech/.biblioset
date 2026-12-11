<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['cle', 'valeur'])]
class Parametre extends Model
{
    protected $table = 'parametres';

    public const DEFAUTS = [
        'duree_emprunt_jours' => '14',
        'expiration_reservation_heures' => '24',
        'penalite_par_jour' => '100',
        'limite_etudiant' => '3',
        'limite_enseignant' => '5',
        'heure_fermeture' => '18:00',
        'token_porte' => '',
        'ips_autorisees' => '',
    ];

    public static function get(string $cle, ?string $defaut = null): ?string
    {
        return self::where('cle', $cle)->value('valeur')
            ?? self::DEFAUTS[$cle]
            ?? $defaut;
    }

    public static function set(string $cle, ?string $valeur): void
    {
        self::updateOrCreate(['cle' => $cle], ['valeur' => $valeur]);
    }
}
