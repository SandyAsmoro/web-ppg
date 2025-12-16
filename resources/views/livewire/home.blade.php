<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

new
#[Layout('components.layouts.landing')] // Menggunakan layout khusus landing page
#[Title('Home - Selamat Datang')]       // Mengatur judul tab browser
class extends Component {
    // Di sini tempat menaruh logic PHP/Backend jika nanti dibutuhkan
    // Contoh: public $email = '';
}; ?>

<div>
    <x-landing.hero />

    <x-landing.visi />

    <x-landing.news />

    <x-landing.agenda />

    <x-landing.generus />

    <x-landing.contact />

</div>
