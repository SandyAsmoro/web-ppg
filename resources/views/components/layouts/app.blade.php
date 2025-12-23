{{-- <x-layouts.app.sidebar :title="$title ?? null">
    <flux:main>
        {{ $slot }}
    </flux:main>
</x-layouts.app.sidebar> --}}

<x-layouts.app.sidebar :title="$title ?? null">
    {{ $slot }}
    <x-toast />
</x-layouts.app.sidebar>
