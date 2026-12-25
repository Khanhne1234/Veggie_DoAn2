<!DOCTYPE html>
<html lang="en">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <!-- Meta, title, CSS, favicons, etc. -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ asset('assets/admin/images/favicon.ico ') }}" type="image/ico" />
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title')</title>

    <!-- Bootstrap -->
    <link href="{{ asset('assets/admin/vendors/bootstrap/dist/css/bootstrap.min.css') }}" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="{{ asset('assets/admin/vendors/font-awesome/css/font-awesome.min.css') }}" rel="stylesheet">
    <!-- NProgress -->
    <link href="{{ asset('assets/admin/vendors/nprogress/nprogress.css') }}" rel="stylesheet">
    <!-- iCheck -->
    <link href="{{ asset('assets/admin/vendors/iCheck/skins/flat/green.css') }}" rel="stylesheet">


    <!-- Toastr CSS -->
    <link rel="stylesheet" href="{{ asset('vendor/flasher/toastr.min.css') }}">


    <!-- Datatables -->

    @php
        $dataTableRoutes = ['admin.categories.index', 'admin.products.index', 'admin.orders.index'];
    @endphp
    @if (in_array(Route::currentRouteName(), $dataTableRoutes))
        <link href="{{ asset('assets/admin/vendors/datatables.net-bs/css/dataTables.bootstrap.min.css') }}"
            rel="stylesheet">
        <link href="{{ asset('assets/admin/vendors/datatables.net-buttons-bs/css/buttons.bootstrap.min.css') }}"
            rel="stylesheet">
        <link
            href="{{ asset('assets/admin/vendors/datatables.net-fixedheader-bs/css/fixedHeader.bootstrap.min.css') }}"
            rel="stylesheet">
        <link href="{{ asset('assets/admin/vendors/datatables.net-responsive-bs/css/responsive.bootstrap.min.css') }}"
            rel="stylesheet">
        <link href="{{ asset('assets/admin/vendors/datatables.net-scroller-bs/css/scroller.bootstrap.min.css') }}"
            rel="stylesheet">
    @endif
    <!-- Custom CSS -->
    <link href="{{ asset('assets/admin/css/custom.css') }}" rel="stylesheet">
    <!-- Custom Theme Style -->
    <link href="{{ asset('assets/admin/build/css/custom.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/admin/css/sidebar.css') }}" rel="stylesheet">
    @stack('styles')

</head>

@php
    $liveListRoutes = [
        'admin.dashboard' => 'admin.live.dashboard',
        'admin.products.index' => 'admin.live.products',
        'admin.categories.index' => 'admin.live.categories',
        'admin.users' => 'admin.live.users',
        'admin.discounts.index' => 'admin.live.discounts',
        'admin.notifications.index' => 'admin.live.notifications',
    ];
    $liveRoute = $liveListRoutes[Route::currentRouteName()] ?? 'admin.live.navigation';
@endphp
<body class="nav-md" data-admin-live-fragment-url="{{ route($liveRoute, request()->query()) }}">
    <div class="container body">
        <div class="main_container">
            @include('admin.partials.side_bar')
            @include('admin.partials.top_nagivation')

            <main>
                @yield('content')
            </main>
            {{--
            @include('admin.partials.footer') --}}
        </div>
    </div>

    <!-- jQuery -->
    <script src="{{ asset('assets/admin/vendors/jquery/dist/jquery.min.js') }}"></script>
    <!-- Bootstrap -->
    <script src="{{ asset('assets/admin/vendors/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
    <!-- FastClick -->
    <script src="{{ asset('assets/admin/vendors/fastclick/lib/fastclick.js') }}"></script>
    <!-- NProgress -->
    <script src="{{ asset('assets/admin/vendors/nprogress/nprogress.js') }}"></script>
    @if (request()->routeIs('admin.dashboard'))
        <script src="{{ asset('assets/admin/vendors/Chart.js/dist/Chart.min.js') }}"></script>
    @endif
    <script src="{{ asset('assets/admin/vendors/iCheck/icheck.min.js') }}"></script>
    <script src="{{ asset('assets/admin/vendors/bootstrap-progressbar/bootstrap-progressbar.min.js') }}"></script>

    <!-- Toastr JS -->
    <script src="{{ asset('vendor/flasher/toastr.min.js') }}"></script>

    @if (in_array(Route::currentRouteName(), $dataTableRoutes))
        <!-- Datatables -->
        <script src="{{ asset('assets/admin/vendors/datatables.net/js/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/datatables.net-buttons/js/dataTables.buttons.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/datatables.net-buttons-bs/js/buttons.bootstrap.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/datatables.net-buttons/js/buttons.flash.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/datatables.net-buttons/js/buttons.html5.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/datatables.net-buttons/js/buttons.print.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/datatables.net-fixedheader/js/dataTables.fixedHeader.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/datatables.net-keytable/js/dataTables.keyTable.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/datatables.net-responsive-bs/js/responsive.bootstrap.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/datatables.net-scroller/js/dataTables.scroller.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/jszip/dist/jszip.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/pdfmake/build/pdfmake.min.js') }}"></script>
        <script src="{{ asset('assets/admin/vendors/pdfmake/build/vfs_fonts.js') }}"></script>
    @endif
    @if (request()->routeIs('admin.contacts.index'))
        <script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
    @endif
    <!-- Custom Theme Scripts -->
    <script src="{{ asset('assets/admin/build/js/custom.js') }}"></script>
    <script src="{{ asset('assets/admin/js/custom.js') }}?v={{ filemtime(public_path('assets/admin/js/custom.js')) }}"></script>
    <script src="{{ asset('assets/admin/js/live-lists.js') }}?v={{ filemtime(public_path('assets/admin/js/live-lists.js')) }}" defer></script>
    @if (request()->routeIs('admin.orders.index', 'admin.order_detail'))
        <script src="{{ asset('assets/admin/js/live-orders.js') }}?v={{ filemtime(public_path('assets/admin/js/live-orders.js')) }}" defer></script>
    @endif

    <script>
        toastr.options = {
            closeButton: true,
            progressBar: true,
            timeOut: 5000,
            extendedTimeOut: 1500,
            positionClass: 'toast-top-right'
        };
    </script>
    <script>
        (() => {
            const current = {
                orders: @json(\App\Models\Order::max('id')),
                contacts: @json(\App\Models\Contact::max('id'))
            };
            let checking = false;

            window.setInterval(async () => {
                if (checking || document.hidden) return;
                checking = true;

                try {
                    const response = await fetch(@json(route('admin.live-update')), {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!response.ok) return;

                    const latest = await response.json();
                    const hasNewOrder = latest.latest_order_id !== current.orders;
                    const hasNewContact = latest.latest_contact_id !== current.contacts;

                    if (hasNewOrder) {
                        current.orders = latest.latest_order_id;
                        @if (!request()->routeIs('admin.orders.index'))
                            toastr.info('Có đơn hàng mới. Vào danh sách đơn hàng để xem.');
                        @endif
                    }
                    if (hasNewContact) {
                        current.contacts = latest.latest_contact_id;
                        toastr.info('Có liên hệ mới. Vào danh sách liên hệ để xem.');
                    }
                } catch (error) {
                    // A later poll will retry if the connection is temporarily unavailable.
                } finally {
                    checking = false;
                }
            }, 5000);
        })();
    </script>
    @if (session('toastr'))
        @php
            $toast = session('toastr');
            $toastType = in_array($toast['type'] ?? '', ['success', 'error', 'info', 'warning'], true)
                ? $toast['type'] : 'info';
        @endphp
        <script>toastr[@json($toastType)](@json($toast['message'] ?? ''));</script>
    @endif

    @if (session('success'))
        <script>
            toastr.success(@json(session('success')));
        </script>
    @endif

    @if (session('error'))
        <script>
            toastr.error(@json(session('error')));
        </script>
    @endif

    @if ($errors->any())
        <script>
            @foreach ($errors->all() as $error)
                toastr.error(@json($error));
            @endforeach
        </script>
    @endif

    @stack('scripts')

</body>

</html>
