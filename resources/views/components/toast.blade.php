<div x-data="{
    notifications: [],
    add(e) {
        this.notifications.push({
            id: Date.now(),
            type: e.detail.type || 'success',
            title: e.detail.title || 'Info',
            message: e.detail.message || '',
            timeout: e.detail.timeout || 5000,
            // [BARU] Menangkap teks untuk disalin
            copyText: e.detail.copyText || null,
            copied: false
        })
    },
    remove(id) {
        this.notifications = this.notifications.filter(n => n.id !== id)
    },
    copy(note) {
        if (!note.copyText) return;
        navigator.clipboard.writeText(note.copyText).then(() => {
            note.copied = true;
            setTimeout(() => {
                note.copied = false;
            }, 2000);
        });
    }
}" @notify.window="add($event)"
    class="fixed bottom-5 right-5 z-50 flex flex-col gap-3 w-full max-w-sm pointer-events-none">
    <template x-for="note in notifications" :key="note.id">
        <div x-show="true" x-init="setTimeout(() => remove(note.id), note.timeout)" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
            x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0 scale-90"
            class="pointer-events-auto w-full overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-zinc-200 dark:bg-zinc-900 dark:border-zinc-700 ring-1 ring-black/5">
            <div class="flex items-start gap-4">
                {{-- Icon berdasarkan Type --}}
                <div class="shrink-0">
                    <template x-if="note.type === 'success'">
                        <div
                            class="flex h-8 w-8 items-center justify-center rounded-full bg-green-50 text-green-600 dark:bg-green-900/30 dark:text-green-400">
                            <flux:icon.check-circle class="size-5" />
                        </div>
                    </template>
                    <template x-if="note.type === 'error'">
                        <div
                            class="flex h-8 w-8 items-center justify-center rounded-full bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400">
                            <flux:icon.x-circle class="size-5" />
                        </div>
                    </template>
                    <template x-if="note.type === 'info'">
                        <div
                            class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                            <flux:icon.information-circle class="size-5" />
                        </div>
                    </template>
                </div>

                <div class="flex-1 pt-0.5 w-0">
                    <p x-text="note.title" class="text-sm font-bold text-zinc-900 dark:text-white"></p>
                    <p x-html="note.message"
                        class="mt-1 text-sm text-zinc-500 dark:text-zinc-400 leading-relaxed break-words"></p>

                    {{-- [BARU] Area Password & Tombol Salin (Inline) --}}
                    <template x-if="note.copyText">
                        <div
                            class="mt-2 flex items-center justify-between gap-2 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-zinc-700 dark:bg-zinc-800/50">

                            {{-- Teks Password --}}
                            <code
                                class="font-mono text-base font-bold text-zinc-800 dark:text-zinc-200 select-all tracking-wide"
                                x-text="note.copyText"></code>

                            {{-- Tombol Salin Kecil --}}
                            <button @click="copy(note)"
                                class="shrink-0 flex items-center justify-center p-1.5 rounded-md transition-all duration-200 focus:outline-none"
                                :class="note.copied ?
                                    'text-green-600 bg-green-100 dark:bg-green-900/30 dark:text-green-400' :
                                    'text-zinc-400 hover:text-zinc-600 hover:bg-zinc-200 dark:hover:bg-zinc-700 dark:hover:text-zinc-200'"
                                title="Salin Password">
                                {{-- Icon Salin --}}
                                <template x-if="!note.copied">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    </svg>
                                </template>

                                {{-- Icon Berhasil (Checklist) --}}
                                <template x-if="note.copied">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </template>
                            </button>
                        </div>
                    </template>
                </div>

                <button @click="remove(note.id)" class="shrink-0 text-zinc-400 hover:text-zinc-500">
                    <flux:icon.x-mark class="size-4" />
                </button>
            </div>
        </div>
    </template>
</div>
