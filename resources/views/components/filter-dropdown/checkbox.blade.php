@props(['value'])

{{--
    Pengganti <flux:menu.checkbox>. Checkbox array native (value + wire:model) -- Livewire
    otomatis mendukung binding checkbox ke public array property tanpa perlu Alpine tambahan.
    Atribut lain yang dioper ke tag ini (mis. x-show untuk cascading Desa -> Kelompok) diteruskan
    ke <label> supaya baris disembunyikan/ditampilkan secara utuh.
--}}
<label
    {{ $attributes->whereDoesntStartWith('wire:model')->merge([
        'class' => 'flex min-h-11 items-center gap-2 rounded-md px-2 py-1.5 text-sm text-zinc-700 dark:text-zinc-200 hover:bg-zinc-50 dark:hover:bg-zinc-800 cursor-pointer',
    ]) }}
>
    <input
        type="checkbox"
        value="{{ $value }}"
        {{ $attributes->whereStartsWith('wire:model') }}
        class="size-4 shrink-0 rounded border-zinc-300 text-primary focus:ring-2 focus:ring-primary/30 dark:border-zinc-600 dark:bg-zinc-800"
    />
    <span class="leading-snug">{{ $slot }}</span>
</label>
