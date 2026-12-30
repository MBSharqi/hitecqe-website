<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') | {{ config('app.name') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="{{ brand_favicon_url() }}" sizes="any">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite('resources/css/backend.css')
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a href="{{ route('admin.dashboard') }}" class="admin-brand">
                <img src="{{ brand_logo_url() }}" alt="" width="34" height="34">
                <span>{{ config('app.name') }}</span>
            </a>
            <nav class="admin-nav" aria-label="Admin">
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">Dashboard</a>
                <a href="{{ route('admin.messages.index') }}" class="{{ request()->routeIs('admin.messages.*') ? 'is-active' : '' }}">Messages</a>
                <a href="{{ route('admin.posts.index') }}" class="{{ request()->routeIs('admin.posts.*') ? 'is-active' : '' }}">Posts</a>
                <a href="{{ route('admin.projects.index') }}" class="{{ request()->routeIs('admin.projects.*') ? 'is-active' : '' }}">Projects</a>
                <a href="{{ route('admin.testimonials.index') }}" class="{{ request()->routeIs('admin.testimonials.*') ? 'is-active' : '' }}">Testimonials</a>
                <a href="{{ route('admin.content.edit', 'home') }}" class="{{ request()->routeIs('admin.content.*') && request()->route('page') === 'home' ? 'is-active' : '' }}">Home content</a>
                <a href="{{ route('admin.content.edit', 'about') }}" class="{{ request()->routeIs('admin.content.*') && request()->route('page') === 'about' ? 'is-active' : '' }}">About content</a>
                <a href="{{ route('admin.content.edit', 'services') }}" class="{{ request()->routeIs('admin.content.*') && request()->route('page') === 'services' ? 'is-active' : '' }}">Services content</a>
                <a href="{{ route('admin.images.index') }}" class="{{ request()->routeIs('admin.images.*') ? 'is-active' : '' }}">Site images</a>
                <a href="{{ route('admin.settings.edit') }}" class="{{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}">Site settings</a>
                <a href="{{ route('admin.password.edit') }}" class="{{ request()->routeIs('admin.password.*') ? 'is-active' : '' }}">Password</a>
                <a href="{{ route('home') }}" target="_blank" rel="noopener">View website</a>
            </nav>
            <form method="POST" action="{{ route('admin.logout') }}" class="admin-logout">
                @csrf
                <button type="submit">Log out</button>
            </form>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <div>
                    <p class="admin-eyebrow">@yield('eyebrow', 'Admin')</p>
                    <h1>@yield('heading', 'Dashboard')</h1>
                </div>
                <div class="admin-user">
                    <span>{{ auth()->user()->name }}</span>
                </div>
            </header>

            <div class="admin-content">
                @if (session('success'))
                    <div class="admin-alert">{{ session('success') }}</div>
                @endif
                @if (session('image_error'))
                    <p class="admin-error" role="alert">{{ session('image_error') }}</p>
                @endif

                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
