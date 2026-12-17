<!DOCTYPE html>
<html lang="en-GB">
    <head>
        <meta charset="utf-8" />
        <title>@yield("title") | {{ config("variables.title") }}</title>
        <meta
            property="og:title"
            content="@yield("title") | {{ config("variables.title") }}"
        />
        <meta
            name="twitter:title"
            content="@yield("title") | {{ config("variables.title") }}"
        />

        <meta
            name="description"
            content="@yield('description', config('variables.description'))"
        />
        <meta
            property="og:description"
            content="@yield('description', config('variables.description'))"
        />
        <meta
            name="twitter:description"
            content="@yield('description', config('variables.description'))"
        />
        <meta
            name="og:image"
            content="{{ Vite::asset("resources/img/website-hero.jpg") }}"
        />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <meta
            name="theme-color"
            content="{{ config("variables.brand_color") }}"
        />
        <meta property="og:type" content="website" />
        <meta name="twitter:card" content="summary_large_image" />

        @stack("meta")

        @fonts
        @vite("resources/css/app.css")
        <x-turnstile.scripts />
    </head>

    <body class="min-h-dvh bg-gray-100">
        <main>
            @yield("content")
        </main>

        @vite("resources/js/app.js")
    </body>
</html>
