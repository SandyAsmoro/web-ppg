<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ $title ?? config('app.name') }}</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/calendarWidget.js', 'resources/js/app.js'])

{{-- <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<style type="text/tailwindcss">
    @theme {
        --color-primary: #14539a;
    }
</style> --}}

<style>
    html {
        /* biar ruang scrollbar selalu “pesen tempat”, jadi layout gak goyang */
        scrollbar-gutter: stable;
    }

    /* beberapa UI lib suka nambah padding waktu scroll lock */
    body,
    [data-scroll-locked] {
        padding-right: 0 !important;
    }
</style>

@fluxAppearance
