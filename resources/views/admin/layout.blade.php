<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Ruang Baca</title>
    @vite(['resources/css/app.css'])
</head>
<body class="admin-body">
    <main class="admin-main @yield('main-class')">
        @yield('content')
    </main>
</body>
</html>
