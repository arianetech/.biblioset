<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\AlerteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CompteController;
use App\Http\Controllers\DepotController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EntreeController;
use App\Http\Controllers\MotDePasseController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\ParametreController;
use App\Http\Controllers\PasskeyController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\StatistiqueController;
use App\Http\Controllers\PvController;
use Illuminate\Support\Facades\Route;

// Public
Route::get('/', [AccueilController::class, 'accueil'])->name('accueil');

// Invités
Route::middleware('guest')->group(function () {
    Route::get('/inscription', [AuthController::class, 'formulaireInscription'])->name('inscription');
    Route::post('/inscription', [AuthController::class, 'inscrire']);
    Route::get('/connexion', [AuthController::class, 'formulaireConnexion'])->name('connexion');
    Route::post('/connexion', [AuthController::class, 'connecter']);
    Route::post('/passkeys/options-demande', [PasskeyController::class, 'optionsDemande'])->name('passkeys.options-demande');
    Route::post('/passkeys/connexion', [PasskeyController::class, 'connecter'])->name('passkeys.connexion');
});

Route::post('/deconnexion', [AuthController::class, 'deconnecter'])->middleware('auth')->name('deconnexion');

// Connectés (compte validé sauf personnel de la bibliothèque)
Route::middleware(['auth', 'compte.valide'])->group(function () {
    Route::get('/mon-profil', [AccueilController::class, 'tableauDeBord'])->name('profil');

    // Catalogue
    Route::get('/catalogue', [CatalogueController::class, 'index'])->name('catalogue');
    Route::get('/documents/{document}', [CatalogueController::class, 'show'])->name('documents.show');
    Route::get('/documents/{document}/fichier', [CatalogueController::class, 'fichier'])->name('documents.fichier');
    Route::get('/documents/{document}/texte', [CatalogueController::class, 'texte'])->name('documents.texte');


    Route::post('/documents/{document}/reserver', [ReservationController::class, 'reserver'])->name('reservations.reserver');
    Route::get('/mes-reservations', [ReservationController::class, 'mesReservations'])->name('reservations.mes');
    Route::post('/reservations/{reservation}/annuler', [ReservationController::class, 'annuler'])->name('reservations.annuler');
    Route::post('/justificatif/renouveler', [CompteController::class, 'renouvelerJustificatif'])->name('justificatif.renouveler');

    // Clés d'accès (WebAuthn)
    Route::post('/passkeys/options-creation', [PasskeyController::class, 'optionsCreation'])->name('passkeys.options-creation');
    Route::post('/passkeys', [PasskeyController::class, 'enregistrer'])->name('passkeys.enregistrer');
    Route::delete('/passkeys/{credential}', [PasskeyController::class, 'detruire'])->name('passkeys.detruire');

    Route::get('/justificatif/{user}', [CompteController::class, 'justificatif'])->name('justificatif');

    Route::post('/suggestions', [CatalogueController::class, 'suggerer'])->name('suggestions');

    Route::get('/depots', [DepotController::class, 'index'])->name('depots');
    Route::post('/depots', [DepotController::class, 'store'])->name('depots.store');
    Route::get('/depots/{depot}/fichier', [DepotController::class, 'fichier'])->name('depots.fichier');
    Route::post('/depots/{depot}/decision', [DepotController::class, 'decider'])->name('depots.decider');

    Route::get('/mes-pv', [PvController::class, 'mes'])->name('pv.mes');
    Route::middleware('role:scolarite,admin')->prefix('scolarite')->name('pv.')->group(function () {
        Route::get('/pv', [PvController::class, 'index'])->name('index');
        Route::post('/pv', [PvController::class, 'store'])->name('store');
        Route::post('/pv/importer', [PvController::class, 'importer'])->name('importer');
        Route::post('/pv/{document}/retirer', [PvController::class, 'retirer'])->name('retirer');
    });

    // Bibliothécaire
    Route::get('/passage/reprendre', [EntreeController::class, 'reprendre'])->name('passage.reprendre');
    Route::post('/passage/{sens}/{jeton}', [EntreeController::class, 'enregistrer'])->middleware('throttle:20,1')->name('passage.enregistrer');
    Route::get('/admin/entrees', [EntreeController::class, 'index'])->middleware('role:admin')->name('admin.entrees');
    Route::get('/admin/affichage', [EntreeController::class, 'lien'])->middleware('role:admin')->name('admin.affichage');
    Route::post('/admin/affichage', [EntreeController::class, 'creerLien'])->middleware('role:admin')->name('admin.affichage.creer');
    Route::post('/admin/affichage/revoquer', [EntreeController::class, 'revoquerLien'])->middleware('role:admin')->name('admin.affichage.revoquer');

    Route::middleware('role:bibliothecaire,admin')->prefix('bibliothecaire')->name('biblio.')->group(function () {

        Route::post('/reservations/{reservation}/retirer', [ReservationController::class, 'consulter'])->name('reservations.retirer');
        Route::post('/documents/{document}/consultation', [ReservationController::class, 'surPlace'])->name('consultations.store');
        Route::resource('documents', DocumentController::class)->except('show');
        Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');



        Route::get('/comptes', [CompteController::class, 'enAttente'])->name('comptes');
        Route::post('/comptes/{user}/valider', [CompteController::class, 'valider'])->name('comptes.valider');
        Route::post('/comptes/{user}/rejeter', [CompteController::class, 'rejeter'])->name('comptes.rejeter');

        Route::get('/alertes', [AlerteController::class, 'index'])->name('alertes');
    });

    // Admin uniquement
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/utilisateurs', [CompteController::class, 'index'])->name('utilisateurs');
        Route::patch('/utilisateurs/{user}/role', [CompteController::class, 'changerRole'])->name('utilisateurs.role');
        Route::get('/parametres', [ParametreController::class, 'index'])->name('parametres');
        Route::post('/parametres', [ParametreController::class, 'update'])->name('parametres.update');
        Route::get('/journaux', [JournalController::class, 'index'])->name('journaux');
        Route::get('/statistiques', [StatistiqueController::class, 'index'])->name('statistiques');
        Route::get('/statistiques/export', [StatistiqueController::class, 'export'])->name('statistiques.export');
    });
});

Route::middleware('guest')->controller(MotDePasseController::class)->group(function () {
    Route::get('/mot-de-passe-oublie', 'demande')->name('password.request');
    Route::post('/mot-de-passe-oublie', 'envoyer')->middleware('throttle:5,1')->name('password.email');
    Route::get('/reinitialisation/{token}', 'formulaire')->name('password.reset');
    Route::post('/reinitialisation', 'enregistrer')->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('guest')->group(function () {
    Route::get('/sso', [\App\Http\Controllers\SsoController::class, 'rediriger'])->name('sso');
    Route::get('/sso/retour', [\App\Http\Controllers\SsoController::class, 'retour'])->name('sso.retour');
});

Route::middleware('auth')->group(function () {
    Route::post('/documents/{document}/prevenir', function (\App\Models\Document $document) {
        abort_unless($document->peutEtreConsultePar(auth()->user()), 403);
        \Illuminate\Support\Facades\DB::table('attentes')->insertOrIgnore(['user_id' => auth()->id(), 'document_id' => $document->id]);

        return back()->with('succes', 'Vous serez prévenu dès que le document sera disponible.');
    })->name('prevenir');
    Route::post('/preferences/whatsapp', function () {
        auth()->user()->forceFill(['whatsapp' => ! auth()->user()->whatsapp])->save();

        return back()->with('succes', 'Préférence enregistrée.');
    })->name('preferences.whatsapp');
});

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/affichage/{token}', [EntreeController::class, 'affichage'])->name('affichage');
    Route::get('/affichage/{token}/codes', [EntreeController::class, 'codes'])->name('affichage.codes');
});

// Le scan est public : le code est vérifié tout de suite, puis l'usager se connecte sans perdre son passage
Route::get('/passage/{sens}/{jeton}', [EntreeController::class, 'scan'])->middleware('throttle:60,1')->name('passage.scan');
