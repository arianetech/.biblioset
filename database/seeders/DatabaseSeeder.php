<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\Parametre;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@enspd.cm'], [
            'name' => 'Administrateur',
            'password' => 'admin12345',
            'role' => 'admin',
            'statut' => 'valide',
        ]);

        User::firstOrCreate(['email' => 'biblio@enspd.cm'], [
            'name' => 'Bibliothécaire',
            'password' => 'biblio12345',
            'role' => 'bibliothecaire',
            'statut' => 'valide',
        ]);

        User::firstOrCreate(['email' => 'scolarite@enspd.cm'], [
            'name' => 'Service de scolarité',
            'password' => 'scolarite12345',
            'role' => 'scolarite',
            'statut' => 'valide',
        ]);

        User::firstOrCreate(['email' => 'etudiant@enspd.cm'], [
            'name' => 'Étudiant Démo',
            'password' => 'etudiant12345',
            'role' => 'etudiant',
            'statut' => 'valide',
            'filiere' => 'Génie informatique',
            'justificatif_expire_at' => now()->addMonths(9),
        ]);

        User::firstOrCreate(['email' => 'enseignant@enspd.cm'], [
            'name' => 'Enseignant Démo',
            'password' => 'enseignant12345',
            'role' => 'enseignant',
            'statut' => 'valide',
            'filiere' => 'Département informatique',
            'justificatif_expire_at' => now()->addMonths(9),
        ]);

        if (! Parametre::where('cle', 'token_porte')->exists()) {
            Parametre::set('token_porte', (string) Str::uuid());
        }

        $documents = [
            ['livre', 'Introduction aux algorithmes', 'Thomas Cormen', 'Génie informatique', 2020, 'INF-ALG-001', 4],
            ['livre', 'Clean Code', 'Robert C. Martin', 'Génie informatique', 2019, 'INF-CC-002', 3],
            ['livre', 'Macroéconomie', 'Gregory Mankiw', 'Économie', 2021, 'ECO-MAC-001', 2],
            ['livre', 'Droit des affaires', 'Paul Didier', 'Droit', 2018, 'DRT-AFF-001', 2],
            ['memoire', "Mémoire : Impact du numérique sur l'éducation au Cameroun", 'A. Mbarga', 'Sciences de l\'éducation', 2023, 'MEM-EDU-045', 1],
            ['memoire', 'Mémoire : Réseaux mobiles et inclusion financière', 'B. Nkoulou', 'Télécommunications', 2022, 'MEM-TEL-031', 1],
            ['rapport', 'Rapport de stage : comptabilité en PME', 'C. Fotso', 'Comptabilité', 2024, 'RAP-CPT-012', 1],
            ['rapport', 'Rapport annuel de la bibliothèque', 'ENSPD', 'Bibliothèque', 2024, 'RAP-BIB-001', 1],
            ['revue', 'Revue camerounaise de gestion — n°12', 'Université de Douala', 'Gestion', 2023, 'REV-GES-012', 2],
            ['support_cours', 'Support de cours : Statistiques descriptives', 'Pr. Etame', 'Statistiques', 2024, 'SUP-STA-007', 5],
            ['support_cours', 'Support de cours : Bases de données', 'Dr. Kamga', 'Génie informatique', 2024, 'SUP-BDD-003', 5],
            ['livre', 'Le système d\'information dans l\'entreprise', 'R. Reix', 'Gestion', 2017, 'GES-SI-004', 2],
        ];

        foreach ($documents as [$type, $titre, $auteur, $filiere, $annee, $cote, $qte]) {
            Document::firstOrCreate(['cote' => $cote], [
                'type' => $type, 'titre' => $titre, 'auteur' => $auteur,
                'filiere' => $filiere, 'annee' => $annee,
                'quantite' => $qte, 'disponibles' => $qte,
            ]);
        }
    }
}
