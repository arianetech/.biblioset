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

        foreach (\App\Models\Reservation::with('user', 'document')->where('statut', 'active')->whereNull('rappel_at')
            ->whereBetween('expire_at', [now(), now()->addDay()])->get() as $r) {
            if (\App\Services\WhatsApp::envoyer($r->user, "Rappel : votre réservation de « {$r->document->titre} » expire bientôt.")) {
                \Illuminate\Support\Facades\DB::table('reservations')->where('id', $r->id)->update(['rappel_at' => now()]);
            }
        }
        $db = \Illuminate\Support\Facades\DB::table('attentes');
        foreach ($db->get() as $a) {
            $doc = \App\Models\Document::find($a->document_id);
            if ($doc?->actif && $doc->disponibles > 0 && \App\Services\WhatsApp::envoyer(\App\Models\User::find($a->user_id), "« {$doc->titre} » est de nouveau disponible.")) {
                \Illuminate\Support\Facades\DB::table('attentes')->where(['user_id' => $a->user_id, 'document_id' => $a->document_id])->delete();
            }
        }

        // Sorties oubliées : on ferme au bout de 12 h. Durée de conservation (12 mois) à faire valider par l'école.
        \App\Models\Entree::whereNull('sortie_at')->where('entree_at', '<', now()->subHours(12))->update(['sortie_at' => now(), 'sortie_auto' => true]);
        \App\Models\Entree::where('entree_at', '<', now()->subMonths(12))->delete();

        return self::SUCCESS;
    }
}
