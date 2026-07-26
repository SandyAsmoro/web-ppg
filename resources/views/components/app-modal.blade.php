@props([
    'variant' => 'form',
    'show' => null,
    'title' => null,
    'description' => null,
    'subtitle' => null,
    'icon' => null,
    'iconVariant' => 'zinc',
    'asForm' => false,
    'submitAction' => 'save',
    'cancelAction' => null,
    'submitText' => 'Simpan',
    'cancelText' => 'Batal',
    'bodyMaxHeight' => null,
    'hideScrollbar' => false,
])

@php
    $description = $description ?? $subtitle;

    // Lebar maksimal responsif (w-full memastikan auto-fit di mobile)
    $widthClass = match ($variant) {
        'confirm' => 'w-full max-w-sm',
        'detail'  => 'w-full max-w-2xl',
        default   => 'w-full max-w-2xl',
    };

    // Tinggi maskimal tetap sesuai standar kondisional field
    $defaultMaxHeight = match ($variant) {
        'confirm' => null,
        'detail'  => '70vh',
        default   => '65vh',
    };

    $maxHeight = $bodyMaxHeight === 'none' ? null : ($bodyMaxHeight ?? $defaultMaxHeight);

    $iconBg = match ($iconVariant) {
        'red'   => 'bg-red-100 text-red-600 dark:bg-red-500/10 dark:text-red-400',
        'amber' => 'bg-amber-100 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
        'green' => 'bg-green-100 text-green-600 dark:bg-green-500/10 dark:text-green-400',
        'blue'  => 'bg-blue-100 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400',
        default => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300',
    };

    $resolvedCancelAction = $cancelAction ?? ($show ? "\$set('" . $show . "', false)" : 'cancel');

    $scrollbarClass = $hideScrollbar
        ? '[&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]'
        : 'pr-1';

    if ($show) {
        $attributes = $attributes->merge(['wire:model' => $show]);
    }
@endphp

<flux:modal {{ $attributes->class(['!p-0 overflow-hidden', $widthClass]) }}>

    {{-- HEADER (Statis, di luar area scroll, px-4 untuk mobile, px-6 untuk tablet/desktop) --}}
    @if ($title || $description || $icon || isset($header))
        <div class="px-4 md:px-6 pt-4 md:pt-6 pb-4 border-b border-zinc-100 dark:border-zinc-800 {{ $icon ? 'flex items-start gap-3' : '' }}">
            @if ($icon)
                <span class="flex size-10 md:size-11 shrink-0 items-center justify-center rounded-full {{ $iconBg }}">
                    <flux:icon :name="$icon" variant="outline" class="size-5 md:size-6" />
                </span>
            @endif

            <div class="min-w-0 flex-1">
                @if (isset($header))
                    {{ $header }}
                @else
                    @if ($title)
                        <flux:heading class="text-lg md:text-xl font-bold">{{ $title }}</flux:heading>
                    @endif
                    @if ($description)
                        <flux:subheading class="text-sm md:text-base mt-1">{{ $description }}</flux:subheading>
                    @endif
                @endif
            </div>
        </div>
    @endif

    {{-- BODY & FOOTER --}}
    @if ($asForm)
        <form wire:submit="{{ $submitAction }}" novalidate class="flex flex-col">
            {{-- WRAPPER BODY (Scrollable internal) --}}
            <div
                @style(['max-height: ' . $maxHeight => $maxHeight])
                class="overflow-y-auto overflow-x-hidden {{ $scrollbarClass }} px-4 md:px-6 py-4 md:py-6 space-y-4 md:space-y-6"
            >
                {{ $slot }}
            </div>

            {{-- FOOTER (Statis di paling bawah) --}}
            <div class="px-4 md:px-6 py-4 border-t border-zinc-100 dark:border-zinc-800 flex justify-end gap-2 md:gap-3">
                @if (isset($footer))
                    {{ $footer }}
                @else
                    <flux:button wire:click="{{ $resolvedCancelAction }}" variant="ghost" class="max-md:min-h-[44px]">
                        {{ $cancelText }}
                    </flux:button>
                    <flux:button type="submit" variant="primary" class="max-md:min-h-[44px]">
                        {{ $submitText }}
                    </flux:button>
                @endif
            </div>
        </form>
    @else
        <div
            @style(['max-height: ' . $maxHeight => $maxHeight])
            class="overflow-y-auto overflow-x-hidden {{ $scrollbarClass }} px-4 md:px-6 py-4 md:py-6 space-y-4 md:space-y-6"
        >
            {{ $slot }}
        </div>

        @if (isset($footer))
            <div class="px-4 md:px-6 py-4 border-t border-zinc-100 dark:border-zinc-800 flex justify-end gap-2 md:gap-3">
                {{ $footer }}
            </div>
        @endif
    @endif

</flux:modal>
