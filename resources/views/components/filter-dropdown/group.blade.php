@props(['heading'])

{{--
    Pengganti <flux:menu.submenu>. Dipakai sebagai accordion native (<details>) supaya:
    - Tidak butuh JS tambahan untuk expand/collapse (native, aksesibel, keyboard-friendly).
    - Tidak bergantung pada hover (yang tidak reliable di layar sentuh) seperti submenu Flux.
--}}
<details class="group border-b border-zinc-100 dark:border-zinc-800 py-1 last:border-b-0" open>
    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 rounded-md px-1 py-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300 hover:bg-zinc-50 dark:hover:bg-zinc-800 [&::-webkit-details-marker]:hidden">
        {{ $heading }}
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            class="size-4 shrink-0 transition-transform group-open:rotate-180">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </summary>

    <div class="space-y-0.5 pb-2 pl-1 pt-1">
        {{ $slot }}
    </div>
</details>
