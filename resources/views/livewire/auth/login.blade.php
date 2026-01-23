<x-layouts.auth.split>

    <div class="flex flex-col gap-2 mb-6 text-center lg:text-left">
        <h1 class="text-2xl font-bold tracking-tight text-zinc-900">
            Selamat Datang
        </h1>
        <p class="text-sm text-zinc-500">
            Masuk untuk mengakses dashboard admin.
        </p>
    </div>

    <x-auth-session-status class="text-center" :status="session('status')" />

    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
        @csrf

        {{-- INPUT EMAIL --}}
        <flux:input
            name="email"
            :label="__('Email address')"
            :value="old('email')"
            type="email"
            required
            autofocus
            autocomplete="email"
            placeholder="nama@email.com"
            class="bg-zinc-50 border border-zinc-400 focus:border-primary focus:ring-primary focus:ring-1 hover:border-primary/50 transition-colors rounded-lg"
        />

        {{-- INPUT PASSWORD --}}
        <div class="relative">
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                viewable
                class="bg-zinc-50 border border-zinc-400 focus:border-primary focus:ring-primary focus:ring-1 hover:border-primary/50 transition-colors rounded-lg"
            />

            {{-- @if (Route::has('password.request'))
                <div class="flex justify-end mt-2">
                    <flux:link class="text-sm font-medium text-primary hover:text-primary-dark transition-colors" :href="route('password.request')" wire:navigate>
                        {{ __('Lupa password?') }}
                    </flux:link>
                </div>
            @endif --}}
        </div>

        {{-- CHECKBOX REMEMBER ME (Diperjelas Style-nya) --}}
        {{-- <div class="flex items-center">
            <flux:checkbox
                name="remember"
                :label="__('Ingat saya')"
                :checked="old('remember')"
                class="text-zinc-600 font-medium data-[checked]:text-primary"
            />
        </div> --}}

        {{-- TOMBOL LOGIN (Style Modern: Rounded, Shadow, Hover Lift) --}}
        <flux:button
            variant="primary"
            type="submit"
            class="w-full top-4 rounded-lg py-3 font-bold text-base tracking-wide shadow-xl shadow-primary/20 hover:shadow-primary/40 hover:-translate-y-0.5 transition-all duration-300 bg-primary hover:bg-primary-dark border-0 text-white"
        >
            {{ __('Masuk Sekarang') }}
        </flux:button>
    </form>

</x-layouts.auth.split>
