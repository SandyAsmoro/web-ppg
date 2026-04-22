<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;

new #[Layout('components.layouts.app')]
class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Appearance')" :subheading="__('Update the appearance settings for your account')">

        {{-- MENGGUNAKAN ALPINE JS DENGAN $WATCH --}}
        <div
            x-data="{
                theme: localStorage.getItem('theme') || 'system',
                init() {
                    // Watcher: Setiap kali 'theme' berubah, jalankan window.updateTheme
                    this.$watch('theme', (value) => {
                        if (typeof window.updateTheme === 'function') {
                            window.updateTheme(value);
                        }
                    });
                }
            }"
            class="w-full space-y-4"
        >
            {{-- Binding Flux Radio ke Alpine Model 'theme' --}}
            <div>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-3">{{ __('Theme Mode') }}</label>
                <flux:radio.group x-model="theme" variant="segmented">
                    <flux:radio value="light" icon="sun">{{ __('Light') }}</flux:radio>
                    <flux:radio value="dark" icon="moon">{{ __('Dark') }}</flux:radio>
                    <flux:radio value="system" icon="computer-desktop">{{ __('System') }}</flux:radio>
                </flux:radio.group>
            </div>

            {{-- Preview Section --}}
            <div class="mt-6 p-4 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800">
                <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 mb-2">{{ __('Preview') }}</p>
                <div class="space-y-2">
                    <div class="flex items-center gap-2">
                        <div class="w-3 h-3 rounded-full" :class="theme === 'light' ? 'bg-yellow-400' : theme === 'dark' ? 'bg-zinc-700' : 'bg-blue-400'"></div>
                        <span class="text-sm text-zinc-600 dark:text-zinc-400">
                            <span x-show="theme === 'light'">{{ __('Light mode - Bright interface for daytime use') }}</span>
                            <span x-show="theme === 'dark'">{{ __('Dark mode - Easy on the eyes for low light') }}</span>
                            <span x-show="theme === 'system'">{{ __('System - Follows your device settings') }}</span>
                        </span>
                    </div>
                </div>
            </div>

            {{-- Info Section --}}
            <div class="mt-4 p-3 rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800">
                <p class="text-sm text-blue-700 dark:text-blue-300">
                    💡 {{ __('Your preference is saved locally and applied immediately across the application.') }}
                </p>
            </div>
        </div>

    </x-settings.layout>
</section>
