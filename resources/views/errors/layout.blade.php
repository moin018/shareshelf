<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · ShareShelf</title>
    <script>
        try {
            var t = localStorage.getItem('ss-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', t);
        } catch (e) {}
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=DM+Sans:opsz,wght@9..40,400..700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/shareshelf.css') }}" rel="stylesheet">
</head>
<body>
    <main class="error-page">
        <div>
            <div class="error-code">@yield('code')</div>
            <h1 class="h2 mt-2">@yield('title')</h1>
            <p class="text-muted mx-auto mb-4">@yield('message')</p>
            <div class="d-flex gap-2 justify-content-center flex-wrap">
                <a href="{{ url('/') }}" class="btn btn-primary">Back to ShareShelf</a>
                <a href="javascript:history.back()" class="btn btn-ghost">Go back</a>
            </div>
        </div>
    </main>
</body>
</html>
