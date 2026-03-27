import '../css/app.css';
/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';

// ==========================================
// 1. TIPTAP SETUP (Letakkan di sini)
// ==========================================
import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Link from '@tiptap/extension-link';
import Underline from '@tiptap/extension-underline';
import TextAlign from '@tiptap/extension-text-align';
import Placeholder from '@tiptap/extension-placeholder';

// Buat global object agar bisa diakses di Blade via Alpine
window.Tiptap = {
    Editor,
    StarterKit,
    Image,
    Link,
    Underline,
    TextAlign,
    Placeholder
};

// ==========================================
// 2. LOGIC TEMA GLOBAL (Kode Lama Anda)
// ==========================================

// Jalankan applyTheme setiap selesai navigasi Livewire (SPA)
document.addEventListener('livewire:navigated', function() {
    const mode = localStorage.getItem('theme') || 'system';
    window.applyTheme(mode);
});

// Fungsi inti untuk menerapkan class 'dark' ke HTML
window.applyTheme = function(mode) {
    const root = document.documentElement;
    const isSystemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

    // Tentukan apakah harus dark mode
    const shouldBeDark = mode === 'dark' || (mode === 'system' && isSystemDark);

    if (shouldBeDark) {
        root.classList.add('dark');
    } else {
        root.classList.remove('dark');
    }
};

// Fungsi yang dipanggil oleh UI (menyimpan ke storage lalu menerapkan)
window.updateTheme = function(mode) {
    localStorage.setItem('theme', mode);
    window.applyTheme(mode);
};

// Event Listener untuk perubahan settingan OS (Real-time)
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', event => {
    if (localStorage.getItem('theme') === 'system') {
        window.applyTheme('system');
    }
});


