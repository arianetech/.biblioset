<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\AlerteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CompteController;
use App\Http\Controllers\DepotController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\ParametreController;
use App\Http\Controllers\PasskeyController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\StatistiqueController;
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
    Route::get('/tableau-de-bord', [AccueilController::class, 'tableauDeBord'])->name('tableau-de-bord');

    // Catalogue
    Route::get('/catalogue', [CatalogueController::class, 'index'])->name('catalogue');
    Route::get('/documents/{document}', [CatalogueController::class, 'show'])->name('documents.show');
    Route::get('/documents/{document}/fichier', [CatalogueController::class, 'fichier'])->name('documents.fichier');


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

    // Bibliothécaire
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
