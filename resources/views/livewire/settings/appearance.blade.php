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
            class="w-full"
        >
            {{-- Binding Flux Radio ke Alpine Model 'theme' --}}
            <flux:radio.group x-model="theme" variant="segmented">
                <flux:radio value="light" icon="sun">{{ __('Light') }}</flux:radio>
                <flux:radio value="dark" icon="moon">{{ __('Dark') }}</flux:radio>
                <flux:radio value="system" icon="computer-desktop">{{ __('System') }}</flux:radio>
            </flux:radio.group>
        </div>

    </x-settings.layout>
</section>
