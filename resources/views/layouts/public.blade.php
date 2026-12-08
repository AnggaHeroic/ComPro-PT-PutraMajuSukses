<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#cb1e1b">

    {{-- Halaman error tidak punya alamat resmi dan tidak boleh menambah query. --}}
    @if (isset($exception))
        <title>@yield('title', 'PT. Putra Maju Sukses')</title>
        <meta name="description" content="@yield('description')">
    @else
        <x-web.seo-meta
            :title="$__env->yieldContent('title')"
            :description="$__env->yieldContent('description', 'PT. Putra Maju Sukses merupakan perusahaan yang bergerak dalam berbagai bidang perdagangan dan layanan.')"
            :share-image="html_entity_decode($__env->yieldContent('share_image'))"
        />
        @yield('schema')
    @endif

    {{-- Favicon --}}
    <x-ui.favicon />

    {{-- Assets --}}
    @vite([
        'resources/css/app.css',
        'resources/js/app.js',
    ])
</head>

<body>
    {{-- Global Navigation --}}
    @include('components.web.navbar')

    {{-- Page Content --}}
    <main id="main-content">
        @yield('content')
    </main>

    {{-- Global Footer --}}
    @include('components.web.footer')
</body>
</html>