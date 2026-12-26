<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'block-view-only'])->group(function () {
    Route::redirect('settings', 'settings/security');

    Route::livewire('profile', 'pages::profile')->name('profile.edit');

    Route::livewire('appearance', 'pages::appearance.index')->name('appearance.edit');

    Route::middleware(['role:super_admin'])->group(function () {
        Route::livewire('landing-page', 'pages::landing-page.index')->name('landing-page.edit');
        Route::livewire('features', 'pages::features.index')->name('features.edit');
        Route::livewire('header-menu', 'pages::header-menu.index')->name('header-menu.edit');
        Route::livewire('popup-information', 'pages::popup-information.index')->name('popup-information.edit');
        Route::livewire('settings/photobooth', 'pages::photobooth.manage')->middleware('feature:photobooth')->name('photobooth.edit');
    });

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});
