@props([
    'show' => 'modalOpen',
    'title' => 'Form',
    'subtitle' => '',
    'action' => 'store',
    'cancelAction' => 'cancel', // PROPS BARU: Nama fungsi cancel di parent
    'submitText' => 'Simpan',
    'cancelText' => 'Batal'
])

{{-- Gunakan $attributes->except agar props lain bisa masuk ke flux:modal --}}
<flux:modal wire:model="{{ $show }}" class="min-w-[400px] md:min-w-[500px]" {{ $attributes }}>
    <div class="space-y-6">

        {{-- Header Modal --}}
        <div>
            <flux:heading size="lg">{{ $title }}</flux:heading>
            @if($subtitle)
                <flux:subheading>{{ $subtitle }}</flux:subheading>
            @endif
        </div>

        {{-- Form Body --}}
        <form wire:submit.prevent="{{ $action }}" class="space-y-4">

            {{-- Slot Input --}}
            {{ $slot }}

            {{-- Footer / Action Buttons --}}
            <div class="flex justify-end gap-2 mt-6 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                {{-- Panggil fungsi cancel dinamis --}}
                <flux:button wire:click="{{ $cancelAction }}" variant="ghost">
                    {{ $cancelText }}
                </flux:button>

                <flux:button type="submit" variant="primary">
                    {{ $submitText }}
                </flux:button>
            </div>
        </form>
    </div>
</flux:modal>
