<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Landing Page' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased font-sans text-zinc-900 bg-white">

    <x-landing.navbar />

    <main>
        {{ $slot }}
    </main>

    <footer class="py-10 text-center text-sm text-zinc-500">
        &copy; {{ date('Y') }} Perusahaan Anda.
    </footer>

</body>
</html>
