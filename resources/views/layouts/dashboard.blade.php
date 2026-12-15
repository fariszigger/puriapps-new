<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') - PuriApps</title>
    <link rel="icon" type="image/png" href="{{ asset('build/assets/logo-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @include('livewire.evaluations-v2.partials.money-input-script')
    @stack('styles')
    <style>
        #global-loading-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 60px;
            /* Matches navbar height roughly to peak out from behind */
            width: 0;
            border-bottom: 3px solid #2563eb;
            z-index: 50;
            /* On top of navbar (z-20) to ensure visibility */
            transition: width 0.3s ease-in-out, opacity 0.3s ease-in-out;
            opacity: 0;
            pointer-events: none;
        }

        #global-loading-bar.loading {
            opacity: 1;
            width: 90%;
        }

        #global-loading-bar.complete {
            width: 100%;
            opacity: 0;
        }
    </style>
</head>

<body
    class="min-h-screen bg-fixed bg-gray-50 dark:bg-gray-900 bg-gradient-to-br from-gray-100 via-gray-200 to-gray-300 text-gray-900">

    <div id="global-loading-bar"></div>
    <nav
        class="bg-white/50 backdrop-blur-lg border-b border-white/40 px-4 lg:px-6 py-2.5 fixed w-full z-20 top-0 left-0 shadow-sm">
        <div class="flex flex-wrap justify-between items-center mx-auto max-w-screen-xl">
            <a href="#" class="flex items-center">
                <img src="{{ asset('build/assets/logo-icon.png') }}" class="mr-3 h-6 sm:h-9 drop-shadow-md"
                    alt="PuriApps Logo" />
                <span class="self-center text-xl font-semibold whitespace-nowrap drop-shadow-md">
                    <span class="text-blue-700">Puri</span><span class="text-red-600">Apps</span>
                </span>
            </a>
            <div class="flex items-center md:order-2">
                
                <livewire:navbar-notifications />

                <button type="button"
                    class="flex items-center mr-3 text-sm bg-white/50 backdrop-blur-md rounded-full md:mr-0 focus:ring-4 focus:ring-gray-300 ring-offset-2 ring-offset-gray-100 pr-3 border border-white/50"
                    id="user-menu-button" aria-expanded="false" data-dropdown-toggle="user-dropdown"
                    data-dropdown-placement="bottom">
                    <span class="sr-only">Open user menu</span>
                    <div
                        class="w-8 h-8 rounded-full bg-gray-600 flex items-center justify-center text-white font-bold border border-white/50 mr-2">
                        {{ auth()->user()->initials() ?? substr(auth()->user()->username, 0, 2) }}
                    </div>
                    <span class="font-medium text-gray-900">{{ auth()->user()->name }}</span>
                </button>
                <!-- Dropdown menu -->
                <div class="hidden z-50 my-4 text-base list-none bg-white/80 backdrop-blur rounded divide-y divide-gray-100 shadow-xl border border-white/50"
                    id="user-dropdown">
                    <div class="py-3 px-4">
                        <span class="block text-sm text-gray-900">{{ auth()->user()->name }}</span>
                        <span
                            class="block text-sm font-medium text-gray-500 truncate">{{ auth()->user()->email ?? auth()->user()->username }}</span>
                    </div>
                    <ul class="py-1" aria-labelledby="user-menu-button">
                        <li>
                            <a href="#" class="block py-2 px-4 text-sm text-gray-700 hover:bg-gray-100">Dashboard</a>
                        </li>
                        @can('manage users')
                            <li>
                                <a href="{{ route('users.index') }}"
                                    class="block py-2 px-4 text-sm text-gray-700 hover:bg-gray-100">User Settings</a>
                            </li>
                        @endcan
                        @can('manage gps')
                            <li>
                                <a href="{{ route('gps-trackers.index') }}"
                                    class="block py-2 px-4 text-sm text-gray-700 hover:bg-gray-100">Manajemen GPS</a>
                            </li>
                        @endcan
                        @hasanyrole('Admin|Direksi|Kepala Kantor Kas')
                            <li>
                                <a href="{{ route('offices.index') }}"
                                    class="block py-2 px-4 text-sm text-gray-700 hover:bg-gray-100">Monitoring Kantor</a>
                            </li>
                        @endhasanyrole
                        <li>
                            <a href="{{ route('profile.edit') }}"
                                class="block py-2 px-4 text-sm text-gray-700 hover:bg-gray-100">Settings</a>
                        </li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST" class="block">
                                @csrf
                                <button type="submit"
                                    class="w-full text-left py-2 px-4 text-sm text-gray-700 hover:bg-gray-100">Sign
                                    out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <livewire:notification-marquee />

    <div class="pt-20 pb-8 px-4 md:px-8 max-w-screen-xl mx-auto h-full">
        <!-- Breadcrumb -->
        <nav class="flex mb-4" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <a href="{{ route('home') }}"
                        class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
                        <svg class="w-3 h-3 me-2.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                            fill="currentColor" viewBox="0 0 20 20">
                            <path
                                d="m19.707 9.293-2-2-7-7a1 1 0 0 0-1.414 0l-7 7-2 2a1 1 0 0 0 1.414 1.414L2 10.414V18a2 2 0 0 0 2 2h3a1 1 0 0 0 1-1v-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v4a1 1 0 0 0 1 1h3a2 2 0 0 0 2-2v-7.586l.293.293a1 1 0 0 0 1.414-1.414Z" />
                        </svg>
                        Dashboard
                    </a>
                </li>
                @yield('breadcrumb-items')
            </ol>
        </nav>

        @yield('content')
        {{ $slot ?? '' }}

        <footer class="mt-8 text-center">
            <p class="text-xs text-gray-500 italic">
                &copy; {{ date('Y') }} PuriApps. Created by Tim IT BPR Puriseger Sentosa.
            </p>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/flowbite@4.0.1/dist/flowbite.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toastConfig = {
                toast: true,
                position: 'bottom-start',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer)
                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                }
            };

            @if(session('success'))
                Swal.mixin({
                    ...toastConfig,
                    customClass: {
                        popup: 'bg-green-500 text-white rounded-lg shadow-lg border border-green-600',
                        timerProgressBar: 'bg-green-700'
                    }
                }).fire({
                    icon: 'success',
                    title: '{{ session('success') }}'
                });
            @endif

            @if(session('error'))
                Swal.mixin({
                    ...toastConfig,
                    customClass: {
                        popup: 'bg-red-500 text-white rounded-lg shadow-lg border border-red-600',
                        timerProgressBar: 'bg-red-700'
                    }
                }).fire({
                    icon: 'error',
                    title: '{{ session('error') }}'
                });
            @endif

            // Loading Bar Logic
            const loadingBar = document.getElementById('global-loading-bar');

            window.addEventListener('beforeunload', function () {
                loadingBar.classList.add('loading');
            });

            document.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', function (e) {
                    const href = this.getAttribute('href');
                    const target = this.getAttribute('target');

                    if (href && href !== '#' && !href.startsWith('javascript:') && !href.startsWith('#') && target !== '_blank') {
                        loadingBar.classList.add('loading');
                    }
                });
            });

            // If it's a redirect or back button, we might need to reset it
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    loadingBar.classList.remove('loading');
                    loadingBar.style.width = '0';
                }
            });

            // Livewire SweetAlert Event Listener
            window.addEventListener('swal:modal', event => {
                const detail = Array.isArray(event.detail) ? event.detail[0] : (event.detail || {});
                Swal.fire({
                    icon: detail.icon || 'warning',
                    title: detail.title || 'Perhatian',
                    text: detail.text || '',
                    confirmButtonColor: '#2563eb',
                });
            });
        });
    </script>
    @livewireScripts
    <script>
        // Handle Livewire session expiry gracefully.
        // When the session expires, Laravel redirects the Livewire AJAX poll to the
        // login page, which returns an empty body (status 200, body: "").
        // Livewire fails to parse it → "Unexpected end of JSON input" → black overlay.
        // Instead, we detect this and redirect the user to login cleanly.
        document.addEventListener('livewire:init', () => {
            Livewire.hook('request', ({ fail }) => {
                fail(({ status, content, preventDefault }) => {
                    // Empty body with 200 = session expired / auth redirect
                    if (status === 200 && (!content || content.trim() === '')) {
                        preventDefault();
                        window.location.href = '{{ route('login') }}';
                    }
                });
            });
        });
    </script>
    @stack('scripts')
</body>

</html>