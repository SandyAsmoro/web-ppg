<x-layouts.app.sidebar :title="$title ?? null">
    {{-- Tambahkan Style CSS ini --}}
    <style>
        /* Sembunyikan scrollbar untuk Chrome, Safari, dan Opera */
        ::-webkit-scrollbar {
            display: none;
        }

        /* Sembunyikan scrollbar untuk Firefox, IE, dan Edge */
        html, body, .main-content {
            -ms-overflow-style: none;  /* IE and Edge */
            scrollbar-width: none;  /* Firefox */
        }
    </style>

    {{ $slot }}
    <x-toast />
</x-layouts.app.sidebar>
