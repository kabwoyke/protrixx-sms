<?php

declare(strict_types=1);

use App\Http\Controllers\LocaleController;
use App\Livewire\Platform\Home;
use Illuminate\Support\Facades\Route;

Route::livewire('/', Home::class)->name('home');

Route::post('/locale', LocaleController::class)->name('locale.update');
