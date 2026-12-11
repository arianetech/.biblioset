<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AudioMotDePasseTest extends TestCase
{
    use RefreshDatabase;

    public function test_texte_audio_et_pages(): void
    {
        $this->get('/mot-de-passe-oublie')->assertOk();
        $this->get('/reinitialisation/abc')->assertOk();
        $this->get('/connexion')->assertOk();
        $this->post('/mot-de-passe-oublie', ['email' => 'inconnu@enspd.test'])->assertSessionHas('succes');

        $user = User::factory()->create(['role' => 'admin', 'statut' => 'valide']);
        $doc = Document::create(['type' => 'ouvrage', 'titre' => 'Réseaux', 'cote' => 'A-1', 'resume' => 'Un cours']);
        $this->actingAs($user)->get("/documents/{$doc->id}/texte")->assertJson(['partial' => true]);
        $this->get("/documents/{$doc->id}")->assertOk()->assertSee('Écouter');
        $this->get('/admin/statistiques')->assertOk();
    }
}
