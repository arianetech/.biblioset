<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('biblio:maintenance')->hourly();

// Rappels et alertes de disponibilité
\Illuminate\Support\Facades\Schedule::command('biblio:maintenance')->everyFifteenMinutes();
