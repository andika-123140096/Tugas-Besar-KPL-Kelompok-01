@props(['title' => 'Warung Komok'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <title>{{ $title }} · Warung Komok</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <a href="#konten-utama" class="sr-only fixed top-4 left-4 z-50 rounded-lg bg-ink px-4 py-3 text-white focus:not-sr-only">Langsung ke konten</a>
    {{ $slot }}
</body>
</html>
