<div class="max-w-3xl mx-auto">

    {{-- Tombol Kembali --}}
    <div class="mb-6">
        <a href="{{ route('muslimun-user.index') }}" wire:navigate
            class="flex items-center gap-2 text-sm text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200 transition">
            <flux:icon icon="arrow-left" class="size-4" />
            Kembali ke Daftar
        </a>
    </div>

    {{-- Form Container --}}
    <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm overflow-hidden">

        {{-- Header Form --}}
        <div class="p-6 bg-zinc-50 dark:bg-zinc-800/50 border-b border-zinc-200 dark:border-zinc-700">
            <div class="flex justify-between items-start gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-zinc-900 dark:text-zinc-100 mb-2">{{ $form->title }}</h1>
                    @if ($form->description)
                        <p class="text-zinc-600 dark:text-zinc-400 whitespace-pre-line">{{ $form->description }}</p>
                    @endif
                </div>

                {{-- Indikator Mode Edit --}}
                @if ($form->muslimunResponses->where('user_id', auth()->id())->isNotEmpty())
                    <flux:badge color="blue" size="sm" icon="pencil-square">Mode Edit</flux:badge>
                @endif
            </div>
        </div>

        {{-- Body Questions --}}
        <div class="p-6 space-y-8">
            <form wire:submit="submit">
                
                {{-- KARENA PERTANYAAN KELOMPOK DAN INFAQ SUDAH BERSATU DARI SUPER ADMIN, KITA CUKUP MELAKUKAN LOOPING SAJA --}}
                @foreach ($form->questions as $index => $question)
                    <div class="space-y-3 pb-6 border-b border-zinc-100 dark:border-zinc-800 last:border-0 last:pb-0">
                        <label class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">
                            <span class="font-bold mr-1">{{ $index + 1 }}.</span>
                            {{ $question->question_text }}
                            <span class="text-red-500">*</span>
                        </label>

                        {{-- Switch Case Input Type --}}
                        @if ($question->question_type === 'textarea')
                            <flux:textarea wire:model="answers.{{ $question->id }}" rows="4"
                                placeholder="Tulis jawaban Anda disini..." />
                        
                        @elseif($question->question_type === 'radio')
                            <div class="space-y-2 mt-2">
                                @if ($question->options && is_array($question->options))
                                    @foreach ($question->options as $option)
                                        <div class="flex items-center gap-2">
                                            <input type="radio" wire:model="answers.{{ $question->id }}"
                                                value="{{ $option }}"
                                                id="q_{{ $question->id }}_{{ Str::slug($option) }}"
                                                class="size-4 text-primary-600 border-zinc-300 focus:ring-primary-600 dark:bg-zinc-800 dark:border-zinc-700">
                                            <label for="q_{{ $question->id }}_{{ Str::slug($option) }}"
                                                class="text-sm text-zinc-700 dark:text-zinc-300 cursor-pointer">
                                                {{ $option }}
                                            </label>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        
                        @elseif($question->question_type === 'checkbox')
                            <div class="space-y-2 mt-2">
                                @if ($question->options && is_array($question->options))
                                    @foreach ($question->options as $option)
                                        <div class="flex items-center gap-2">
                                            <input type="checkbox" wire:model="answers.{{ $question->id }}"
                                                value="{{ $option }}"
                                                id="q_{{ $question->id }}_{{ Str::slug($option) }}"
                                                class="rounded border-zinc-300 text-primary-600 shadow-sm focus:ring-primary-600 dark:border-zinc-700 dark:bg-zinc-900 dark:focus:ring-primary-600 size-4">
                                            <label for="q_{{ $question->id }}_{{ Str::slug($option) }}"
                                                class="text-sm text-zinc-700 dark:text-zinc-300 cursor-pointer">
                                                {{ $option }}
                                            </label>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        
                        @elseif($question->question_type === 'select')
                            <div class="mt-2">
                                <flux:select wire:model="answers.{{ $question->id }}"
                                    placeholder="Pilih salah satu...">
                                    @if ($question->options && is_array($question->options))
                                        @foreach ($question->options as $option)
                                            <flux:select.option value="{{ $option }}">{{ $option }}
                                            </flux:select.option>
                                        @endforeach
                                    @endif
                                </flux:select>
                            </div>
                        
                        @elseif($question->question_type === 'number')
                            <flux:input wire:model="answers.{{ $question->id }}" type="number"
                                placeholder="Masukkan angka..." />
                                
                        @elseif($question->question_type === 'file')
                            <flux:input type="file" wire:model="answers.{{ $question->id }}" />
                            
                        @else
                            {{-- Default Text Input --}}
                            <flux:input wire:model="answers.{{ $question->id }}" type="text"
                                placeholder="Jawaban singkat..." />
                        @endif

                        {{-- Error Message --}}
                        @error("answers.{$question->id}")
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div class="mt-8 pt-4 border-t border-zinc-100 dark:border-zinc-700 flex justify-end gap-3">
                    <flux:button href="{{ route('muslimun-user.index') }}" wire:navigate variant="ghost">Batal
                    </flux:button>

                    @php
                        $isEdit = $form->muslimunResponses->where('user_id', auth()->id())->isNotEmpty();
                    @endphp
                    <flux:button type="submit" variant="primary" icon="paper-airplane">
                        {{ $isEdit ? 'Perbarui Jawaban' : 'Kirim Jawaban' }}
                    </flux:button>
                </div>
            </form>
        </div>
    </div>
</div>