<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'OneAuthor')</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    @vite('resources/css/app.css')
</head>
<body class="bg-[#F9F6F0] flex items-center justify-center min-h-screen p-4">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <a href="/" class="inline-flex items-center">
                <span class="text-xl font-display tracking-tight">
                    <span class="text-[#2D5A3F] font-bold">Home</span><span class="text-[#C17B5B] font-bold">Nest</span><span class="text-[#2D5A3F] font-bold">Guide</span>
                </span>
            </a>
        </div>
        <div class="bg-white rounded-2xl border border-[#E8E3D9] p-6 shadow-sm">
            @yield('content')
        </div>
    </div>
</body>
</html>
