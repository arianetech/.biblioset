<?php

namespace App\Console\Commands;

use App\Services\BibliothequeService;
use Illuminate\Console\Command;

class MaintenanceBibliotheque extends Command
{
    protected $signature = 'biblio:maintenance';

    protected $description = 'Expire les réservations non utilisées';

    public function handle(BibliothequeService $biblio): int
    {
        $expirees = $biblio->expirerReservations();
        $this->info("Réservations expirées : {$expirees}");

        return self::SUCCESS;
    }
}
