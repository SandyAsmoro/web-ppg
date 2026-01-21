@props([
    'show' => 'modalOpen',
    'title' => 'Form',
    'subtitle' => '',
    'action' => 'store',
    'cancelAction' => 'cancel',
    'submitText' => 'Simpan',
    'cancelText' => 'Batal',
])

{{-- Tambahkan style lokal untuk menyembunyikan scrollbar --}}
<style>
    .no-scrollbar::-webkit-scrollbar {
        display: none;
    }

    .no-scrollbar {
        -ms-overflow-style: none;
        /* IE and Edge */
        scrollbar-width: none;
        /* Firefox */
    }
</style>

<flux:modal wire:model="{{ $show }}"
    class="min-w-[400px] md:min-w-[500px] max-h-[90vh] flex flex-col !p-0 overflow-hidden" {{ $attributes }}>

    {{-- Header (Fixed) --}}
    <div class="px-6 pt-6 pb-4 border-b border-zinc-100 dark:border-zinc-800 shrink-0 bg-white dark:bg-zinc-900 z-10">
        <flux:heading size="lg">{{ $title }}</flux:heading>
        @if ($subtitle)
            <flux:subheading>{{ $subtitle }}</flux:subheading>
        @endif
    </div>

    {{-- Form Body (Scrollable, No Scrollbar) --}}
    <div class="flex-1 overflow-y-auto no-scrollbar px-6 py-4">
        <form wire:submit.prevent="{{ $action }}" id="modalForm_{{ $action }}" class="space-y-4" novalidate>
            {{ $slot }}
        </form>
    </div>

    {{-- Footer (Fixed) --}}
    <div
        class="px-6 py-4 border-t border-zinc-100 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900/50 shrink-0 flex justify-end gap-2">
        <flux:button wire:click="{{ $cancelAction }}" variant="ghost">
            {{ $cancelText }}
        </flux:button>

        {{-- Tombol submit memicu form via ID --}}
        <flux:button type="submit" form="modalForm_{{ $action }}" variant="primary">
            {{ $submitText }}
        </flux:button>
    </div>

</flux:modal>
