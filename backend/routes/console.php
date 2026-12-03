<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('listings:expire')->dailyAt('01:00');
// Arsip FIRMS tahun lalu biasanya lengkap awal tahun; impor ulang aman (ON CONFLICT DO NOTHING).
Schedule::command('firms:import')->monthlyOn(1, '02:00');
