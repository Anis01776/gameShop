<?php

use App\Models\Jeu;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    Jeu::whereDate('date_limite_reduction', '<', today())
        ->update(['reduction' => 0, 'date_limite_reduction' => null]);
})->everyMinute()->name('expirer-reduction');
