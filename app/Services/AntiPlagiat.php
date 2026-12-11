<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/** Comparaison locale : part des suites de 5 mots déjà présentes dans les documents publiés. */
class AntiPlagiat
{
    /** @return array{0:?int,1:?string} taux et document le plus proche ; [null, null] si le texte est illisible */
    public static function analyser(string $chemin): array
    {
        $source = self::suites($chemin);
        if (! $source) {
            return [null, null];
        }
        $trouvees = [];
        $max = 0;
        $proche = null;
        foreach (Document::whereNotNull('fichier_path')->where('type', '!=', 'pv_notes')->cursor() as $doc) {
            $communes = array_intersect_key($source, self::suites($doc->fichier_path));
            $trouvees += $communes;
            if (count($communes) > $max) {
                [$max, $proche] = [count($communes), $doc->titre];
            }
        }

        return [(int) round(100 * count($trouvees) / count($source)), $proche];
    }

    private static function suites(string $chemin): array
    {
        if (! Storage::exists($chemin)) {
            return [];
        }
        try {
            $r = Process::timeout(30)->run(['pdftotext', '-enc', 'UTF-8', Storage::path($chemin), '-']);
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
        if (! $r->successful()) {
            return [];
        }
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower(mb_scrub($r->output())), $m);
        $suites = [];
        for ($i = 0; $i + 5 <= count($m[0]); $i++) {
            $suites[implode(' ', array_slice($m[0], $i, 5))] = true;
        }

        return $suites;
    }
}
