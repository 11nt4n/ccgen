<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#7BADE9">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" href="{{ asset('icons/app-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/app-192.png') }}">
    <title>{{ $title ?? 'Masuk' }} | Pusat Sertifikasi TKSS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    {{ $slot }}
</body>
</html>
