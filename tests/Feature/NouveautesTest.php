<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NouveautesTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_pv_rappels_et_pages(): void
    {
        Storage::fake();
        $this->get('/inscription')->assertOk()->assertDontSee('historique de passages');
        $this->get('/connexion')->assertOk();
        $this->get('/sso')->assertNotFound();

        $scol = User::factory()->create(['role' => 'scolarite', 'statut' => 'valide']);
        $etu = User::factory()->create(['role' => 'etudiant', 'statut' => 'valide', 'telephone' => '600000000']);
        $pdf = fn ($nom) => UploadedFile::fake()->create($nom, 10, 'application/pdf');

        $this->actingAs($scol)->post('/scolarite/pv/importer', ['annee' => 2026, 'fichiers' => [$pdf($etu->email.'.pdf'), $pdf('inconnu@x.cm.pdf')]]);
        $this->assertSame(0, Document::count());
        $this->post('/scolarite/pv/importer', ['annee' => 2026, 'fichiers' => [$pdf($etu->email.'.pdf')]]);
        $this->assertDatabaseHas('documents', ['type' => 'pv_notes', 'auteur_id' => $etu->id]);
        $this->get('/scolarite/pv')->assertOk();

        $doc = Document::create(['type' => 'ouvrage', 'titre' => 'Livre', 'cote' => 'L-1', 'quantite' => 1, 'disponibles' => 0]);
        Reservation::forceCreate(['user_id' => $etu->id, 'document_id' => $doc->id, 'statut' => 'active', 'expire_at' => now()->addHours(5)]);
        $this->actingAs($etu)->get("/documents/{$doc->id}")->assertOk()->assertSee('Me prévenir');
        $this->get('/mon-profil')->assertOk();
        $this->get('/catalogue')->assertOk()->assertDontSee('name="mot_cle"', false);
        $this->artisan('biblio:maintenance')->assertSuccessful();
        $this->assertNotNull(Reservation::first()->rappel_at);
    }
}
