@php
    use function Statamic\trans as __;
@endphp

<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', Statamic::cpLocale()) }}"
    dir="{{ Statamic::cpDirection() }}"
>
    <head>
        @include('statamic::partials.head')
    </head>

    <body
        @if ($user && $user->getPreference('strict_accessibility')) data-contrast="increased" @endif
    >
        <div
            id="statamic"
            data-page="{{ json_encode($page ?? Statamic::nonInertiaPageData()) }}"
        >
            @yield('content')
        </div>

        @include('statamic::partials.scripts')
        @yield('scripts')
    </body>
</html>
