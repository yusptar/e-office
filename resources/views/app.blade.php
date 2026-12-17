<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="bg-gray-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/x-icon" href="{{ asset('img/logorst.png') }}">
        <title inertia>E-Office</title>
        <!-- Fonts -->
        <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans.woff2') }}" as="font" type="font/woff2" crossorigin>
        <style>
            @font-face {
                font-family: 'Plus Jakarta Sans';
                font-style: normal;
                font-weight: 200 800;
                font-display: swap;
                src: url({{ asset('fonts/plus-jakarta-sans.woff2') }}) format('woff2');
            }
        </style>

        <!-- Styles -->
        <link rel="stylesheet" href="{{ env('ALT_CSS_URL') }}">

        <!-- Scripts -->
        @routes
        
        <script src="{{ env('ALT_SCRIPT_URL') }}" defer></script>
        <script>window.baseUrl = "{{ url('/') }}";</script>
        <script>window.jabatanId = {{ auth()->check() ? auth()->user()->jabatan_id : 0 }};</script>
    </head>
    <body class="font-sans antialiased text-sm text-gray-800 bg-gray-50">
        @inertia
        @env ('local')
            {{-- <script src="http://localhost:3000/browser-sync/browser-sync-client.js"></script> --}}
        @endenv
    </body>
</html>
