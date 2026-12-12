<?php

namespace Tests\Feature;

use App\Models\Entree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntreeTest extends TestCase
{
    use RefreshDatabase;

    private function url(string $sens, int $age = 0): string
    {
        $t = (string) (time() - $age);

        return "/passage/{$sens}/{$t}.".hash_hmac('sha256', $sens.'|'.$t, config('app.key'));
    }

    public function test_lien_secret_et_codes(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'statut' => 'valide']);
        $this->get('/affichage/n-importe-quoi')->assertNotFound();

        $lien = $this->actingAs($admin)->post('/admin/affichage')->assertRedirect()->baseResponse->getSession()->get('lien');
        auth()->logout();
        $this->get($lien)->assertOk()->assertSee('ENTRÉE');
        $codes = $this->get($lien.'/codes')->assertOk()->json();
        $this->assertStringContainsString('/passage/entree/', $codes['entree']);
        $this->assertStringContainsString('/passage/sortie/', $codes['sortie']);

        $this->actingAs($admin)->post('/admin/affichage/revoquer');
        auth()->logout();
        $this->get($lien)->assertNotFound();
    }

    public function test_les_qr_utilisent_l_adresse_publique(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'statut' => 'valide']);
        $lien = $this->actingAs($admin)->post('/admin/affichage')->baseResponse->getSession()->get('lien');
        auth()->logout();
        config(['services.bibliotheque.url' => 'http://192.168.1.20:8002']);

        $this->get($lien.'/codes')->assertJsonPath('entree', fn ($u) => str_starts_with($u, 'http://192.168.1.20:8002/passage/entree/'));
    }

    public function test_scan_sans_etre_connecte_puis_connexion_lente(): void
    {
        $etu = User::factory()->create(['role' => 'etudiant', 'statut' => 'valide', 'email' => 'e@enspd.cm', 'password' => 'secret123']);

        $this->get($this->url('entree', 300))->assertStatus(410);
        $this->get($this->url('entree'))->assertRedirect('/connexion');

        $this->travel(2)->minutes(); // la connexion dure plus que les 30 s du code
        $this->post('/connexion', ['email' => 'e@enspd.cm', 'password' => 'secret123'])->assertRedirect(route('passage.reprendre'));
        $this->get('/passage/reprendre')->assertOk()->assertSee('entrée');
        $this->post('/passage/entree/reprise')->assertSessionHas('succes');
        $this->assertSame($etu->id, Entree::first()->user_id);

        $this->post('/passage/entree/reprise')->assertStatus(410);
    }

    public function test_passages_et_incoherences(): void
    {
        $etu = User::factory()->create(['role' => 'etudiant', 'statut' => 'valide', 'matricule' => 'M-001', 'prenom' => 'Awa']);
        $admin = User::factory()->create(['role' => 'admin', 'statut' => 'valide']);
        $this->actingAs($etu);

        $this->get($this->url('entree', 300))->assertStatus(410);
        $this->get($this->url('sortie'))->assertOk();
        $this->get('/passage/entree/'.explode('/', $this->url('sortie'))[3])->assertStatus(410);

        $this->post($this->url('entree'))->assertSessionHas('succes');
        $this->post($this->url('entree'))->assertSessionHas('info');
        $this->assertSame(1, Entree::count());

        Entree::query()->update(['entree_at' => now()->subHours(2)]);
        $this->post($this->url('entree'))->assertSessionHas('alerte');
        $this->assertSame('sortie_manquante', Entree::first()->anomalie);

        $this->post($this->url('sortie'))->assertSessionHas('succes');
        Entree::query()->update(['sortie_at' => now()->subHours(1)]);
        $this->post($this->url('sortie'))->assertSessionHas('alerte');
        $this->assertSame(3, Entree::count());

        $this->actingAs($admin)->get('/admin/entrees')->assertOk()->assertSee('M-001')->assertSee('Sortie non enregistrée')->assertSee('table-danger', false);
        config(['services.bibliotheque.ips' => '10.9.9.0/24']);
        $this->actingAs($etu)->get($this->url('entree'))->assertForbidden();
    }
}
