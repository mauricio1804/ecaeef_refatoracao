<?php

use App\Livewire\Inventory\Index as InventoryIndex;
use App\Livewire\Loans\Index as LoansIndex;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::view('/', 'dashboard')->name('home');

    Route::livewire('inventory', InventoryIndex::class)->name('inventory.index');
    Route::livewire('loans', LoansIndex::class)->name('loans.index');
});

require __DIR__.'/settings.php';
