<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccesDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function usager(string $role = 'etudiant'): User
    {
        return User::factory()->create(['role' => $role, 'statut' => 'valide']);
    }

    private function document(array $attributs): Document
    {
        Storage::fake();
        Storage::put('documents/test.pdf', '%PDF-1.4');

        return Document::create($attributs + ['type' => 'rapport', 'titre' => 'Titre secret', 'cote' => 'T-1', 'fichier_path' => 'documents/test.pdf']);
    }

    public function test_un_etudiant_ne_voit_jamais_le_pv_d_un_autre(): void
    {
        $proprietaire = $this->usager();
        $pv = $this->document(['type' => 'pv_notes', 'auteur_id' => $proprietaire->id]);

        $this->actingAs($this->usager());
        $this->get('/catalogue')->assertDontSee('Titre secret');
        $this->get("/documents/{$pv->id}")->assertNotFound();
        $this->get("/documents/{$pv->id}/fichier")->assertForbidden();

        $this->actingAs($proprietaire)->get("/documents/{$pv->id}/fichier")->assertOk();
        $this->assertDatabaseHas('journaux', ['action' => 'consultation_restreinte']);
    }

    public function test_document_restreint_reserve_a_l_encadreur(): void
    {
        $encadreur = $this->usager('enseignant');
        $doc = $this->document(['niveau_acces' => 'restreint', 'encadreur_id' => $encadreur->id]);

        $this->actingAs($this->usager())->get("/documents/{$doc->id}/fichier")->assertForbidden();
        $this->actingAs($encadreur)->get("/documents/{$doc->id}/fichier")->assertOk();
    }
}
