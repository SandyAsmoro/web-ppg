<?php

use App\Models\User;

test('returns a successful response', function () {
    // 1. Buat user palsu
    $user = User::factory()->create();

    // 2. Login sebagai user tersebut ('actingAs') lalu akses route 'home'
    $response = $this->actingAs($user)->get(route('home'));

    // 3. Pastikan sekarang statusnya 200 (Berhasil dibuka)
    $response->assertStatus(200);
});
