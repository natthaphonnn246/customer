<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ time() }}">
    
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CMS')</title>

    {{-- Fonts --}}
    <link href="https://fonts.googleapis.com/css2?family=Prompt&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">

    {{-- Bootstrap --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- Fontawesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    {{-- jQuery + UI (โหลดครั้งเดียว) --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://code.jquery.com/ui/1.14.1/jquery-ui.min.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.14.1/themes/base/jquery-ui.css">

    {{-- Sweetalert --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.46.0/dist/apexcharts.min.js"></script>
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>

<body class="bg-light" style="font-family: 'prompt';">

<x-portal-sidebar
    :status-alert="$status_alert ?? 0"
    :status-all="$status_all ?? 0"
    :status-waiting="$status_waiting ?? 0"
    :status-action="$status_action ?? 0"
    :status-completed="$status_completed ?? 0"
    :user-name="$user_name->name ?? 'ไม่ระบุ'"
>
</x-portal-sidebar>

<main class="content-wrapper p-3 p-md-4 bg-gray-100" id="bgs">
    <div class="bg-white mt-14 md:mt-1">
        @yield('content')
    </div>
   
</main>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

@stack('scripts')
</body>
</html>
