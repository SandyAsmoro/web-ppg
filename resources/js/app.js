import '../css/app.css';

// Jalankan applyTheme setiap selesai navigasi Livewire (SPA)
document.addEventListener('livewire:navigated', function() {
    const mode = localStorage.getItem('theme') || 'system';
    window.applyTheme(mode);
});

// === LOGIC TEMA GLOBAL ===

// 1. Fungsi inti untuk menerapkan class 'dark' ke HTML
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

// 2. Fungsi yang dipanggil oleh UI (menyimpan ke storage lalu menerapkan)
window.updateTheme = function(mode) {
    localStorage.setItem('theme', mode);
    window.applyTheme(mode);
};

// 3. Event Listener untuk perubahan settingan OS (Real-time)
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', event => {
    if (localStorage.getItem('theme') === 'system') {
        window.applyTheme('system');
    }
});
