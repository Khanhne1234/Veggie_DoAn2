<!doctype html>
<html class="no-js" lang="vi">



<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>@yield('title')</title>
    <meta name="robots" content="noindex, follow" />
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Place favicon.png in the root directory -->
    <link rel="shortcut icon" href="{{ asset('assets/clients/img/favicon.png') }}" type="image/x-icon" />
    <!-- Font Icons css -->
    <link rel="stylesheet" href="{{ asset('assets/clients/css/font-icons.css') }}">
    <!-- plugins css -->
    <link rel="stylesheet" href="{{ asset('assets/clients/css/plugins.css') }}">
    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="{{ asset('assets/clients/css/style.css') }}">
    <!-- Responsive css -->
    <link rel="stylesheet" href="{{ asset('assets/clients/css/responsive.css') }}">

    <!--Import css toastr-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" />
    <!-- Import custom CSS -->
    <link rel="stylesheet" href="{{ asset('assets/clients/css/custom.css') }}">
</head>

<body data-product-live-url="{{ route('products.live') }}">
    <div class="body-wrapper">
        @include('clients.partials.header_home')
        <main>
            @yield('content')
        </main>
        @include('clients.partials.footer_home')

    </div>

    <!-- preloader area start -->
    <div class="preloader d-none" id="preloader">
        <div class="preloader-inner">
            <div class="spinner">
                <div class="dot1"></div>
                <div class="dot2"></div>
            </div>
        </div>
    </div>
    <!-- preloader area end -->

    <!--Jquery-->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- All JS Plugins -->
    <script src="{{ asset('assets/clients/js/plugins.js') }}"></script>
    <!-- Main JS -->
    <script src="{{ asset('assets/clients/js/main.js') }}"></script>
    <!--Jquery toastr-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    @if (session('toastr'))
        @php
            $toast = session('toastr');
            $toastType = in_array($toast['type'] ?? '', ['success', 'error', 'info', 'warning'], true)
                ? $toast['type']
                : 'info';
        @endphp
        <script>
            toastr.options = {
                closeButton: true,
                progressBar: true,
                timeOut: 5000,
                extendedTimeOut: 1500,
                positionClass: 'toast-top-right'
            };

            toastr["{{ $toastType }}"](@json($toast['message'] ?? ''));
        </script>
    @endif
    <!--Javascript-->
    <script src="{{ asset('assets/clients/js/custom.js') }}?v={{ filemtime(public_path('assets/clients/js/custom.js')) }}"></script>
    <script src="{{ asset('assets/clients/js/cart-live.js') }}?v={{ filemtime(public_path('assets/clients/js/cart-live.js')) }}" defer></script>
    <script src="{{ asset('assets/clients/js/product-live.js') }}?v={{ filemtime(public_path('assets/clients/js/product-live.js')) }}" defer></script>
    @include('clients.partials.chat_ai')
</body>

</html>
