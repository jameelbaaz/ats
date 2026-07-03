@props(['title' => null, 'fullWidth' => false])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{$title ?? 'Workopia | Find Your Dream Job'}}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}" />

    <link rel="icon" type="image/x-icon" href="{{ asset('images/favicon.ico') }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha512-Avb2QiuDEEvB4bZJYdft2mNjVShBftLdPG8FJ0V7irTLQ8Uo0qcPxh4Plq7G5tGm0rU+1SPhVotteLpBERwTkw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
     {{-- @vite('resources/css/app.css') --}}
     @vite(['resources/css/app.css', 'resources/js/app.js'])
     @stack('styles')

   
</head>
<body class="bg-gray-100">
  <x-header :fullWidth="$fullWidth" />
  
  @if (request()->is('/'))
        <x-hero-component />
        <x-top-banner />
  @endif

<main class="{{ $fullWidth ? 'w-full px-4 mt-4' : 'container mx-auto p-4 mt-4' }}">
    {{ $slot }}
</main>

    <script src={{ asset('js/script.js') }}></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @if (session()->has('success') || session()->has('error'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof Swal === 'undefined') {
                    return;
                }

                Swal.fire({
                    icon: @json(session()->has('success') ? 'success' : 'error'),
                    title: @json(session()->has('success') ? 'Success' : 'Error'),
                    text: @json(session('success') ?? session('error')),
                    confirmButtonColor: '#2563eb',
                    background: '#ffffff',
                    color: '#0f172a',
                });
            });
        </script>
    @endif
    @stack('scripts')
</body>
</html>
