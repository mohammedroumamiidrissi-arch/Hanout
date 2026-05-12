<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Default SEO. Vue updates these per-route at runtime. --}}
    <title>{{ config('app.name', 'Hanout') }} — Your local shop, delivered via WhatsApp</title>
    <meta name="description" content="Browse fresh stock at Hanout — drinks, snacks, daily essentials. Order in seconds via WhatsApp with free local delivery. Open 7/7.">
    <meta name="theme-color" content="#16a34a">
    <link rel="canonical" href="{{ url(request()->path() === '/' ? '' : request()->path()) }}">

    {{-- Open Graph (Facebook, WhatsApp link previews, etc.) --}}
    <meta property="og:site_name" content="{{ config('app.name', 'Hanout') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ config('app.name', 'Hanout') }} — Your local shop">
    <meta property="og:description" content="Order daily essentials in seconds via WhatsApp. Free local delivery.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}_MA">

    {{-- Twitter card --}}
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ config('app.name', 'Hanout') }}">
    <meta name="twitter:description" content="Order daily essentials in seconds via WhatsApp.">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="whatsapp-number" content="{{ env('WHATSAPP_NUMBER', '') }}">
    <meta name="admin-path" content="{{ config('app.admin_path', 'mgmt-x7k2') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 antialiased">
    <div id="app"></div>
</body>
</html>
