<?php

namespace Tests\Feature;

use App\Models\Depot;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DepotTest extends TestCase
{
    use RefreshDatabase;

    public function test_circuit_encadreur_puis_bibliothecaire(): void
    {
        Storage::fake();
        [$etudiant, $prof, $biblio] = array_map(
            fn ($role) => User::factory()->create(['role' => $role, 'statut' => 'valide']),
            ['etudiant', 'enseignant', 'bibliothecaire']
        );

        $this->actingAs($etudiant)->get('/depots')->assertOk();
        $this->post('/depots', [
            'type' => 'memoire', 'titre' => 'Mon mémoire', 'resume' => 'Résumé', 'niveau_acces' => 'campus',
            'encadreur_id' => $prof->id, 'consentement' => 1,
            'fichier' => UploadedFile::fake()->create('m.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $url = '/depots/'.Depot::first()->id.'/decision';

        $this->actingAs($biblio)->post($url, ['decision' => 'valider'])->assertForbidden();
        $this->actingAs($prof)->post($url, ['decision' => 'valider'])->assertSessionHasErrors('similarite');
        $this->post($url, ['decision' => 'valider', 'similarite' => 12]);
        $this->assertSame(0, Document::count());
        $this->actingAs($biblio)->get('/depots')->assertOk();
        $this->post($url, ['decision' => 'valider']);

        $this->assertDatabaseHas('documents', ['titre' => 'Mon mémoire', 'auteur_id' => $etudiant->id]);
    }
}
