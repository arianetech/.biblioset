<?php

namespace App\Http\Controllers;

use App\Models\Entree;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Deux QR (entrée / sortie) affichés par une page à lien secret. Chaque code change toutes les 10 s
 * et reste valable 30 s. Le scan enregistre aussitôt l'heure du serveur, pour tous les rôles.
 */
class EntreeController extends Controller
{
    private const VALIDITE = 30;

    private const DOUBLE_SCAN = 30;

    private function signer(string $sens, string $t): string
    {
        return hash_hmac('sha256', $sens.'|'.$t, config('app.key'));
    }

    private function jetonValide(string $sens, string $jeton): bool
    {
        [$t, $sig] = array_pad(explode('.', $jeton, 2), 2, '');

        return in_array($sens, ['entree', 'sortie'], true) && ctype_digit($t) && hash_equals($this->signer($sens, $t), $sig)
            && time() - (int) $t <= self::VALIDITE && (int) $t <= time() + 5;
    }

    private function surPlace(Request $request): bool
    {
        $ips = array_filter(array_map('trim', explode(',', (string) config('services.bibliotheque.ips'))));

        return ! $ips || IpUtils::checkIp($request->ip(), $ips);
    }

    private function affichageActif(string $token): void
    {
        abort_unless(DB::table('affichages')->where('jeton_hash', hash('sha256', $token))->whereNull('revoque_at')->exists(), 404);
    }

    // --- Page d'affichage (sans compte) ---

    public function affichage(string $token)
    {
        $this->affichageActif($token);

        return view('entrees.affichage', ['token' => $token]);
    }

    public function codes(string $token)
    {
        $this->affichageActif($token);
        if ($racine = config('services.bibliotheque.url')) {
            URL::forceRootUrl($racine);
        }
        $t = (string) time();
        $url = fn (string $sens) => route('passage.scan', [$sens, $t.'.'.$this->signer($sens, $t)]);

        return response()->json(['entree' => $url('entree'), 'sortie' => $url('sortie')])->header('Cache-Control', 'no-store');
    }

    // --- Scan par l'usager ---

    public function scan(Request $request, string $sens, string $jeton)
    {
        abort_unless($this->jetonValide($sens, $jeton), 410, 'Code expiré : scannez à nouveau le QR code affiché à l\'entrée.');
        abort_unless($this->surPlace($request), 403, 'Scan possible uniquement depuis le réseau de la bibliothèque.');

        if (! $request->user()) {
            // Code valable à cet instant : on le garde en mémoire le temps de la connexion (5 min)
            $request->session()->put('passage_attente', ['sens' => $sens, 'at' => time()]);
            $request->session()->put('url.intended', route('passage.reprendre'));

            return redirect()->route('connexion')->with('info', 'Connectez-vous pour enregistrer votre '.($sens === 'entree' ? 'entrée' : 'sortie').'.');
        }

        return view('entrees.passage', ['sens' => $sens, 'jeton' => $jeton]);
    }

    public function reprendre(Request $request)
    {
        $p = $request->session()->pull('passage_attente');
        if (! $p || time() - $p['at'] > 300) {
            return redirect()->route('profil')->with('info', 'Scannez à nouveau le QR code de la bibliothèque.');
        }
        $request->session()->put('passage_ok', ['sens' => $p['sens'], 'at' => time()]);

        return view('entrees.passage', ['sens' => $p['sens'], 'jeton' => 'reprise']);
    }

    public function enregistrer(Request $request, string $sens, string $jeton)
    {
        $ok = $request->session()->pull('passage_ok');
        $reprise = $ok && $ok['sens'] === $sens && time() - $ok['at'] <= 120;
        abort_unless($reprise || $this->jetonValide($sens, $jeton), 410, 'Code expiré : scannez à nouveau.');
        abort_unless($this->surPlace($request), 403);
        $uid = $request->user()->id;

        [$niveau, $message] = DB::transaction(function () use ($uid, $sens) {
            $ouverte = Entree::where('user_id', $uid)->whereNull('sortie_at')->whereNull('anomalie')->lockForUpdate()->first();
            $dernier = Entree::where('user_id', $uid)->latest('id')->first();
            $recent = fn ($d) => $d && $d->diffInSeconds(now()) < self::DOUBLE_SCAN;

            if ($sens === 'entree') {
                if ($ouverte && $recent($ouverte->entree_at)) {
                    return ['info', 'Entrée déjà enregistrée.'];
                }
                $depuis = $ouverte?->entree_at;
                $ouverte?->update(['anomalie' => 'sortie_manquante']);
                Entree::create(['user_id' => $uid, 'entree_at' => now()]);

                return $ouverte
                    ? ['warning', 'Attention : vous étiez déjà enregistré à l\'intérieur depuis '.$depuis->format('H:i').'. Votre nouvelle entrée est enregistrée.']
                    : ['success', 'Entrée enregistrée. Bonne lecture !'];
            }

            if ($ouverte) {
                $ouverte->update(['sortie_at' => now()]);

                return ['success', 'Sortie enregistrée. À bientôt !'];
            }
            if ($recent($dernier?->sortie_at)) {
                return ['info', 'Sortie déjà enregistrée.'];
            }
            Entree::create(['user_id' => $uid, 'sortie_at' => now(), 'anomalie' => 'entree_manquante']);

            return ['warning', 'Attention : aucune entrée n\'était enregistrée. Votre sortie est notée.'];
        });

        return redirect()->route('profil')->with($niveau === 'success' ? 'succes' : ($niveau === 'warning' ? 'alerte' : 'info'), $message);
    }

    // --- Administration ---

    public function index()
    {
        return view('entrees.index', [
            'entrees' => Entree::with('user')->orderByRaw('coalesce(entree_at, sortie_at) desc')->paginate(30),
            'presents' => Entree::whereNull('sortie_at')->whereNull('anomalie')->count(),
        ]);
    }

    public function lien()
    {
        return view('entrees.lien', ['actif' => DB::table('affichages')->whereNull('revoque_at')->exists()]);
    }

    public function creerLien()
    {
        DB::table('affichages')->whereNull('revoque_at')->update(['revoque_at' => now()]);
        $token = Str::random(48);
        DB::table('affichages')->insert(['jeton_hash' => hash('sha256', $token), 'created_at' => now()]);

        // Le lien complet n'est montré qu'une fois : seul son empreinte est conservée
        return redirect()->route('admin.affichage')->with('lien', route('affichage', $token));
    }

    public function revoquerLien()
    {
        DB::table('affichages')->whereNull('revoque_at')->update(['revoque_at' => now()]);

        return back()->with('succes', 'Lien révoqué.');
    }
}
