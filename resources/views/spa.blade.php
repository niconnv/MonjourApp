<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MonjourApp — Money Journal</title>

    {{-- Font Inter dari Google Fonts (clean, modern, cocok untuk dashboard) --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet" />

    {{-- Vite: load CSS dan JS yang sudah dikompilasi --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    {{--
        Ini adalah satu-satunya elemen HTML yang dibutuhkan.
        Vue akan mengambil alih <div id="app"> dan me-render semua halaman di dalamnya.
        Semua routing, layout, dan komponen dihandle oleh Vue Router.
    --}}
    <div id="app"></div>
</body>
</html>
