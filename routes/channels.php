<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('fund-management', function ($user) {
    // Hanya Super Admin & Admin Bidang (Penggalang Dana / Pengurus Harian) yang diizinkan masuk channel ini
    return $user->hasRole('super-admin') ||
           ($user->hasRole('admin-bidang') && in_array($user->scope_bidang, ['Penggalang Dana', 'Pengurus Harian']));
});

Broadcast::channel('transaction-management', function ($user) {
    // Hanya Super Admin & Admin Bidang (Penggalang Dana / Pengurus Harian) yang diizinkan masuk channel ini
    return $user->hasRole('super-admin') ||
           ($user->hasRole('admin-bidang') && in_array($user->scope_bidang, ['Penggalang Dana', 'Pengurus Harian']));
});
