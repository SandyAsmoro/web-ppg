<x-layouts.auth.split>

    <div class="flex flex-col gap-2 mb-2 text-center lg:text-left">
        <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">
            Selamat Datang
        </h1>
        <p class="text-sm text-zinc-500 dark:text-zinc-400">
            Masuk untuk mengakses dashboard admin.
        </p>
    </div>

    <x-auth-session-status class="text-center" :status="session('status')" />

    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
        @csrf

        <flux:input
            name="email"
            :label="__('Email address')"
            :value="old('email')"
            type="email"
            required
            autofocus
            autocomplete="email"
            placeholder="nama@email.com"
        />

        <div class="relative">
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                viewable
            />

            @if (Route::has('password.request'))
                <div class="flex justify-end mt-2">
                    <flux:link class="text-sm font-medium text-primary hover:text-primary-dark" :href="route('password.request')" wire:navigate>
                        {{ __('Lupa password?') }}
                    </flux:link>
                </div>
            @endif
        </div>

        <flux:checkbox name="remember" :label="__('Ingat saya')" :checked="old('remember')" />

        <flux:button variant="primary" type="submit" class="w-full py-2.5 font-bold shadow-lg shadow-primary/20 hover:shadow-primary/40 transition-all">
            {{ __('Masuk Sekarang') }}
        </flux:button>
    </form>

    @if (Route::has('register'))
        <div class="text-center text-sm text-zinc-500 dark:text-zinc-400 pt-2">
            Belum punya akun?
            <flux:link :href="route('register')" wire:navigate class="font-bold text-primary hover:underline ml-1">
                Daftar disini
            </flux:link>
        </div>
    @endif

</x-layouts.auth.split>
