<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PvTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_scolarite_ajoute_un_pv_que_seul_l_etudiant_concerne_voit(): void
    {
        Storage::fake();
        [$scolarite, $etudiant, $autre, $biblio] = array_map(
            fn ($role) => User::factory()->create(['role' => $role, 'statut' => 'valide']),
            ['scolarite', 'etudiant', 'etudiant', 'bibliothecaire']
        );

        $this->actingAs($scolarite)->get('/scolarite/pv')->assertOk();
        $this->post('/scolarite/pv', [
            'email' => $etudiant->email, 'titre' => 'PV semestre 1', 'annee' => 2026,
            'fichier' => UploadedFile::fake()->create('pv.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $url = '/documents/'.Document::first()->id.'/fichier';

        $this->actingAs($etudiant)->get('/mes-pv')->assertSee('PV semestre 1');
        $this->get($url)->assertOk();
        $this->get('/scolarite/pv')->assertForbidden();
        $this->actingAs($autre)->get('/mes-pv')->assertDontSee('PV semestre 1');
        $this->get($url)->assertForbidden();
        $this->actingAs($biblio)->get($url)->assertForbidden();
    }
}
