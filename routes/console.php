<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('biblio:maintenance')->hourly();
