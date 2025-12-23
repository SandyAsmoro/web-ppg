<div
    x-data="{
        notifications: [],
        add(e) {
            this.notifications.push({
                id: Date.now(),
                type: e.detail.type || 'success',
                title: e.detail.title || 'Info',
                message: e.detail.message || '',
                timeout: e.detail.timeout || 5000
            })
        },
        remove(id) {
            this.notifications = this.notifications.filter(n => n.id !== id)
        }
    }"
    @notify.window="add($event)"
    class="fixed bottom-5 right-5 z-50 flex flex-col gap-3 w-full max-w-sm pointer-events-none"
>
    <template x-for="note in notifications" :key="note.id">
        <div
            x-show="true"
            x-init="setTimeout(() => remove(note.id), note.timeout)"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
            x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0 scale-90"
            class="pointer-events-auto w-full overflow-hidden rounded-xl bg-white p-4 shadow-lg border border-zinc-200 dark:bg-zinc-900 dark:border-zinc-700 ring-1 ring-black/5"
        >
            <div class="flex items-start gap-4">
                {{-- Icon berdasarkan Type --}}
                <div class="shrink-0">
                    <template x-if="note.type === 'success'">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-50 text-green-600 dark:bg-green-900/30 dark:text-green-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    </template>
                    <template x-if="note.type === 'error'">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </div>
                    </template>
                    <template x-if="note.type === 'info'">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </template>
                </div>

                <div class="flex-1 pt-0.5">
                    <p x-text="note.title" class="text-sm font-bold text-zinc-900 dark:text-white"></p>
                    <p x-html="note.message" class="mt-1 text-sm text-zinc-500 dark:text-zinc-400 leading-relaxed break-words"></p>
                </div>

                <button @click="remove(note.id)" class="shrink-0 text-zinc-400 hover:text-zinc-500">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
    </template>
</div>
