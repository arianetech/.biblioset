<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatistiqueController extends Controller
{
    private function tableaux(): array
    {
        $classement = fn (string $table) => DB::table($table)
            ->join('documents', 'documents.id', '=', "$table.document_id")
            ->selectRaw('documents.titre as libelle, count(*) as total')
            ->groupBy('documents.id', 'documents.titre')->orderByDesc('total')->limit(10)->get();
        $textes = fn (string $table) => DB::table($table)
            ->selectRaw('texte as libelle, count(*) as total')->groupBy('texte')->orderByDesc('total')->limit(10)->get();

        return [
            'Documents les plus consultés' => $classement('consultations'),
            'Documents les plus réservés' => $classement('reservations'),
            'Consultations par filière' => DB::table('consultations')->join('users', 'users.id', '=', 'consultations.user_id')
                ->selectRaw("coalesce(users.filiere, 'Non renseignée') as libelle, count(*) as total")
                ->groupBy('libelle')->orderByDesc('total')->get(),
            'Recherches sans résultat' => $textes('recherches_vides'),
            'Suggestions d\'acquisition' => $textes('suggestions'),
        ];
    }

    public function index()
    {
        return view('statistiques.index', ['tableaux' => $this->tableaux()]);
    }

    public function export(): StreamedResponse
    {
        $tableaux = $this->tableaux();

        return response()->streamDownload(function () use ($tableaux) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($tableaux as $titre => $lignes) {
                fputcsv($out, [$titre], ';');
                foreach ($lignes as $l) {
                    // Neutralise les formules à l'ouverture dans un tableur
                    fputcsv($out, [preg_replace('/^[=+\-@]/', "'$0", $l->libelle), $l->total], ';');
                }
            }
            fclose($out);
        }, 'statistiques.csv', ['Content-Type' => 'text/csv']);
    }
}
