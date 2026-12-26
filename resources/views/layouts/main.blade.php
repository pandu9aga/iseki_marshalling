<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Marshalling System</title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="{{ asset('assets/img/kaiadmin/favicon.png') }}" type="image/x-icon" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{ asset('assets/css/fonts.min.css') }}" />
    <script>var baseUrl = "{{ asset('') }}";</script>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/plugins.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/kaiadmin.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/all.min.css') }}" />

    <!-- Dynamic Favicon -->
    <script src="/iseki_pro_app/js/dynamic-favicon.js"></script>
    <script>document.addEventListener("DOMContentLoaded", function() { setDynamicFavicon("trolley", "Marshalling"); });</script>

    <!-- Dynamic Favicon Assets -->
    <link rel="stylesheet" href="/iseki_pro_app/css/icon.css">
    <script src="/iseki_pro_app/js/dynamic-favicon.js"></script>
    <script>document.addEventListener("DOMContentLoaded", function() { setDynamicFavicon("trolley", "Marshalling"); });</script>

    <style>
        :root {
            --primary: #F36494;
            --primary-color: #F36494;
            --primary-light: #f8bbd0;
        }
        .sidebar .sidebar-wrapper .nav .nav-item.active a {
            color: #F36494 !important;
        }
        .sidebar .sidebar-wrapper .nav .nav-item.active a .fas,
        .sidebar .sidebar-wrapper .nav .nav-item.active a .far {
            color: #F36494 !important;
        }
        .sidebar .nav > .nav-item a {
            color: #333 !important;
        }
        .sidebar .nav > .nav-item a i {
            color: #555 !important;
        }
        .btn-primary {
            background-color: #F36494 !important;
            border-color: #F36494 !important;
        }
        .main-panel {
            overflow-y: auto;
        }
        .main-panel > .container,
        .main-panel > .container-fluid {
            overflow: visible;
        }
        .main-panel > .container {
            margin-top: 60px !important;
            padding-top: 0.5rem !important;
        }
        .main-panel .page-header {
            margin-bottom: 0.5rem !important;
        }
        .btn-primary:hover {
            background-color: #c2185b !important;
            border-color: #c2185b !important;
        }
        .btn-info {
            background-color: #1e65e9ff !important;
            border-color: #1e65e9ff !important;
        }
        .btn-info:hover {
            background-color: #1865c2ff !important;
            border-color: #1865c2ff !important;
        }
        .text-primary {
            color: #F36494 !important;
        }
        .page-item.active .page-link {
            background-color: #F36494 !important;
            border-color: #F36494 !important;
        }
        a {
            color: #F36494;
        }
        .form-check-input:checked {
            background-color: #F36494;
            border-color: #F36494;
        }
        table.dataTable tbody tr {
            cursor: pointer;
            transition: background-color 0.2s;
        }
        table.dataTable tbody tr:hover {
            background-color: rgba(233, 30, 99, 0.05) !important;
        }
        .nav-pills .nav-link.active {
            background-color: #e91e63;
        }
        .logo-header[data-background-color="purple"],
        .navbar-header[data-background-color="purple"] {
            background: #F36494 !important;
        }
        @media screen and (max-width: 991.5px) {
            .sidebar .logo-header span.fw-bold {
                color: #FFFFFF !important;
            }
        }
        /* Style default (untuk ukuran layar normal/besar) */
        .marshalling-text {
            font-size: 16px;
            color: #F36494;
        }

        /* Style saat ukuran layar kecil (contoh: lebar layar di bawah 768px / mode mobile) */
        @media (max-width: 767px) {
            .marshalling-text {
                color: #FFFFFF;
            }
        }

        /* Floating Toast Alert Part Kurang */
        #partKurangToastContainer {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 99998;
            width: 360px;
            max-width: calc(100vw - 36px);
            max-height: calc(100vh - 120px);
            overflow-y: auto;
            pointer-events: none;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .part-kurang-toast {
            pointer-events: auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.22), 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1px solid #ffeeba;
            border-left: 6px solid #ffc107;
            overflow: hidden;
            animation: slideInDown 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            transition: opacity 0.3s ease, transform 0.3s ease;
        }
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        .part-kurang-toast-header {
            padding: 10px 14px;
            background: #fff8e1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #fff2b2;
        }
        .part-kurang-toast-body {
            padding: 12px 14px;
        }
        .part-kurang-toast .comment-text {
            background: #fff9e6;
            border-radius: 6px;
            padding: 8px 12px;
            font-weight: 700;
            color: #212529;
            font-size: 0.95rem;
            word-break: break-word;
            border: 1px dashed #ffd54f;
            margin-top: 6px;
            margin-bottom: 6px;
        }

        /* Custom Purple Outline Button (for kategori salah) */
        .btn-outline-purple {
            color: #6f42c1 !important;
            border-color: #6f42c1 !important;
            background-color: transparent !important;
        }
        .btn-outline-purple:hover {
            color: #ffffff !important;
            background-color: #6f42c1 !important;
            border-color: #6f42c1 !important;
        }
        .btn-check:checked + .btn-outline-purple,
        .btn-check:active + .btn-outline-purple,
        .btn-outline-purple.active,
        .btn-outline-purple:active {
            color: #ffffff !important;
            background-color: #6f42c1 !important;
            border-color: #6f42c1 !important;
            box-shadow: 0 0 0 0.25rem rgba(111, 66, 193, 0.4) !important;
        }
    </style>
    @yield('style')
</head>
<body>
    @if(!request()->routeIs('login'))
    <div class="wrapper">
        <div class="sidebar" data-background-color="white">
            <div class="sidebar-logo">
                <div class="logo-header" data-background-color="white">
                    <a href="{{ route('login') }}" class="logo d-flex align-items-center text-decoration-none ps-3">
                        <span class="marshalling-text fw-bold">Marshalling</span>
                    </a>

                    <div class="nav-toggle">
                        <button class="btn btn-toggle toggle-sidebar"><i class="gg-menu-right"></i></button>
                        <button class="btn btn-toggle sidenav-toggler"><i class="gg-menu-left"></i></button>
                    </div>
                    <button class="topbar-toggler more"><i class="gg-more-vertical-alt"></i></button>
                </div>
            </div>
            <div class="sidebar-wrapper scrollbar scrollbar-inner">
                <div class="sidebar-content">
                    <ul class="nav nav-primary">
                        @if(Auth::guard('admin')->check())
                        <li class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <a href="{{ route('admin.dashboard') }}">
                                <i class="fas fa-tachometer-alt"></i>
                                <p class="{{ request()->routeIs('admin.dashboard') ? 'text-primary' : '' }}">Dashboard</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.pick.index') ? 'active' : '' }}">
                            <a href="{{ route('admin.pick.index') }}">
                                <i class="fas fa-qrcode"></i>
                                <p class="{{ request()->routeIs('admin.pick.index') ? 'text-primary' : '' }}">Pick</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.pick.records') ? 'active' : '' }}">
                            <a href="{{ route('admin.pick.records') }}">
                                <i class="fas fa-clipboard-list"></i>
                                <p class="{{ request()->routeIs('admin.pick.records') ? 'text-primary' : '' }}">Pick Record</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.records.*') && !request()->routeIs('admin.ng.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.records.index') }}">
                                <i class="fas fa-file-alt"></i>
                                <p>Record List</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.summary') ? 'active' : '' }}">
                            <a href="{{ route('admin.summary') }}">
                                <i class="fas fa-chart-line"></i>
                                <p class="{{ request()->routeIs('admin.summary') ? 'text-primary' : '' }}">Rangkuman Jam</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.ng.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.ng.index') }}">
                                <i class="fas fa-exclamation-triangle"></i>
                                <p class="{{ request()->routeIs('admin.ng.*') ? 'text-primary' : '' }}">NG</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.empty-part.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.empty-part.index') }}">
                                <i class="fas fa-box-open"></i>
                                <p class="{{ request()->routeIs('admin.empty-part.*') ? 'text-primary' : '' }}">Empty Part</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.report-empty.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.report-empty.list') }}">
                                <i class="fas fa-flag"></i>
                                <p class="{{ request()->routeIs('admin.report-empty.*') ? 'text-primary' : '' }}">Report Empty</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.part-kurang.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.part-kurang.list') }}">
                                <i class="fas fa-clipboard-list"></i>
                                <p class="{{ request()->routeIs('admin.part-kurang.*') ? 'text-primary' : '' }}">Part Kurang</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.users.index') }}">
                                <i class="fas fa-users-cog"></i>
                                <p class="{{ request()->routeIs('admin.users.*') ? 'text-primary' : '' }}">User Admin</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.types.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.types.index') }}">
                                <i class="fas fa-car"></i>
                                <p class="{{ request()->routeIs('admin.types.*') ? 'text-primary' : '' }}">Type Traktor</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.main-types.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.main-types.index') }}">
                                <i class="fas fa-layer-group"></i>
                                <p class="{{ request()->routeIs('admin.main-types.*') ? 'text-primary' : '' }}">Kategori (Main Type)</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.foto-parts.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.foto-parts.index') }}">
                                <i class="fas fa-camera"></i>
                                <p class="{{ request()->routeIs('admin.foto-parts.*') ? 'text-primary' : '' }}">Foto Part</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.punishments.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.punishments.index') }}">
                                <i class="fas fa-gavel"></i>
                                <p class="{{ request()->routeIs('admin.punishments.*') ? 'text-primary' : '' }}">Punishment</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.member-areas.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.member-areas.index') }}">
                                <i class="fas fa-map-marked-alt"></i>
                                <p class="{{ request()->routeIs('admin.member-areas.*') ? 'text-primary' : '' }}">Member Area</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.member-perakitans.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.member-perakitans.index') }}">
                                <i class="fas fa-people-carry"></i>
                                <p class="{{ request()->routeIs('admin.member-perakitans.*') ? 'text-primary' : '' }}">Member Perakitan</p>
                        <li class="nav-item {{ request()->routeIs('admin.map-areas.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.map-areas.index') }}">
                                <i class="fas fa-map"></i>
                                <p class="{{ request()->routeIs('admin.map-areas.*') ? 'text-primary' : '' }}">Map Area</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('admin.marshalling-settings.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.marshalling-settings.index') }}">
                                <i class="fas fa-sort-amount-down"></i>
                                <p class="{{ request()->routeIs('admin.marshalling-settings.*') ? 'text-primary' : '' }}">Marshalling Setting</p>
                            </a>
                        </li>
                        @endif

                        @if(Auth::guard('member')->check())
                        <li class="nav-item {{ request()->routeIs('member.record.create') ? 'active' : '' }}">
                            <a href="{{ route('member.record.create') }}">
                                <i class="fas fa-qrcode"></i>
                                <p class="{{ request()->routeIs('member.record.create') ? 'text-primary' : '' }}">Scan Record</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('member.records.index') ? 'active' : '' }}">
                            <a href="{{ route('member.records.index') }}">
                                <i class="fas fa-history"></i>
                                <p class="{{ request()->routeIs('member.records.index') ? 'text-primary' : '' }}">Riwayat Hari Ini</p>
                            </a>
                        </li>
                        @endif

                        @if(Auth::guard('perakitan')->check())
                        <li class="nav-item {{ request()->routeIs('perakitan.comment.*') ? 'active' : '' }}">
                            <a href="{{ route('perakitan.comment.index') }}">
                                <i class="fas fa-comment-dots"></i>
                                <p class="{{ request()->routeIs('perakitan.comment.*') ? 'text-primary' : '' }}">Part Kurang</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('perakitan.prosedur.*') ? 'active' : '' }}">
                            <a href="{{ route('perakitan.prosedur.index') }}">
                                <i class="fas fa-file-pdf"></i>
                                <p class="{{ request()->routeIs('perakitan.prosedur.*') ? 'text-primary' : '' }}">Prosedur</p>
                            </a>
                        </li>
                        @endif

                        @if(!Auth::guard('admin')->check() && !Auth::guard('member')->check() && !Auth::guard('perakitan')->check())
                        <li class="nav-item {{ request()->routeIs('public.part-kurang.*') ? 'active' : '' }}">
                            <a href="{{ route('public.part-kurang.index') }}">
                                <i class="fas fa-clipboard-list"></i>
                                <p class="{{ request()->routeIs('public.part-kurang.*') ? 'text-primary' : '' }}">Part Kurang</p>
                            </a>
                        </li>
                        <li class="nav-item {{ request()->routeIs('login') ? 'active' : '' }}">
                            <a href="{{ route('login') }}">
                                <i class="fas fa-sign-in-alt"></i>
                                <p>Halaman Login</p>
                            </a>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>

        <div class="main-panel">
            <div class="main-header">
                <div class="main-header-logo">
                    <div class="logo-header" data-background-color="purple">
                        <a href="{{ route('login') }}" class="logo d-flex align-items-center text-decoration-none ps-3">
                            <span class="fw-bold text-white" style="font-size: 14px;">Marshalling</span>
                        </a>
                        <div class="nav-toggle">
                            <button class="btn btn-toggle toggle-sidebar"><i class="gg-menu-right"></i></button>
                            <button class="btn btn-toggle sidenav-toggler"><i class="gg-menu-left"></i></button>
                        </div>
                        <button class="topbar-toggler more"><i class="gg-more-vertical-alt"></i></button>
                    </div>
                </div>
                <nav class="navbar navbar-header navbar-expand-lg border-bottom" data-background-color="purple">
                    <div class="container-fluid">
                        <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
                            @if(Auth::guard('admin')->check() || Auth::guard('member')->check() || Auth::guard('perakitan')->check())
                            <li class="nav-item dropdown hidden-caret">
                                <a class="dropdown-toggle profile-pic" data-bs-toggle="dropdown" href="#" aria-expanded="false">
                                    <span class="profile-username">
                                        <span class="fw-bold text-white">
                                            @if(Auth::guard('admin')->check())
                                                 {{ Auth::guard('admin')->user()->name }}
                                            @elseif(Auth::guard('member')->check())
                                                {{ Auth::guard('member')->user()->nama }}
                                            @elseif(Auth::guard('perakitan')->check())
                                                {{ Auth::guard('perakitan')->user()->nama }}
                                            @endif
                                        </span>
                                    </span>
                                </a>
                                <ul class="dropdown-menu dropdown-user animated fadeIn">
                                    <div class="dropdown-user-scroll scrollbar-outer">
                                        <li>
                                            <form id="logout-form" action="{{ route('logout') }}" method="POST">
                                                @csrf
                                                <button type="submit" class="dropdown-item">Logout</button>
                                            </form>
                                        </li>
                                    </div>
                                </ul>
                            </li>
                            <li class="nav-item d-lg-none">
                                <div class="nav-link text-white fw-bold">
                                    <i class="fas fa-user"></i>
                                    @if(Auth::guard('admin')->check()) {{ Auth::guard('admin')->user()->name }}
                                    @elseif(Auth::guard('member')->check()) {{ Auth::guard('member')->user()->nama }}
                                    @elseif(Auth::guard('perakitan')->check()) {{ Auth::guard('perakitan')->user()->nama }}
                                    @endif
                                </div>
                            </li>
                            <li class="nav-item d-lg-none">
                                <a class="nav-link text-white fw-bold" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a>
                            </li>
                            @else
                            <li class="nav-item">
                                <a href="{{ route('login') }}" class="btn btn-light btn-sm text-primary fw-bold px-3">
                                    <i class="fas fa-sign-in-alt me-1"></i>Login
                                </a>
                            </li>
                            @endif
                        </ul>
                    </div>
                </nav>
            </div>

            @if(session('success') || session('error') || $errors->any())
            <div class="container-fluid pt-2">
                @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                @endif
                @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                @endif
                @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                @endif
            </div>
            @endif

            @yield('content')

            <footer class="footer">
                <div class="container-fluid d-flex justify-content-between">
                    <div class="copyright">
                        <script>document.write(new Date().getFullYear());</script>, Iseki <span class="text-primary">Marshalling</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>
    @else
    <div class="wrapper" style="padding: 10px;">
        @yield('content')
    </div>
    @endif

    <script src="{{ asset('assets/js/core/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugin/datatables/datatables.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugin/sweetalert/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('assets/js/kaiadmin.min.js') }}"></script>
    <script src="{{ asset('assets/js/sound-cache.js') }}?v={{ file_exists(public_path('assets/js/sound-cache.js')) ? filemtime(public_path('assets/js/sound-cache.js')) : '1' }}"></script>
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        if (window.SoundCache) {
            window.SoundCache.init("{{ asset('') }}");
        }
    </script>

    @if(Auth::guard('member')->check())
    <!-- Container Toast Notifikasi Part Kurang Realtime -->
    <div id="partKurangToastContainer"></div>

    <!-- Modal Scan QR NIK Member Perakitan untuk Terima Part Kurang -->
    <div class="modal fade" id="scanPerakitanNikModal" tabindex="-1" data-bs-backdrop="static" style="z-index: 99999;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-qrcode me-2"></i>Scan QR NIK Member Perakitan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="btn-group btn-group-sm w-100 mb-3" role="group">
                        <button type="button" class="btn btn-outline-success active" id="pkBtnModeScanner">
                            <i class="fas fa-barcode me-1"></i>Scanner
                        </button>
                        <button type="button" class="btn btn-outline-success" id="pkBtnModeCamera">
                            <i class="fas fa-camera me-1"></i>Kamera
                        </button>
                    </div>
                    <div id="pkScannerBox">
                        <input type="text" id="pkNikScannerInput" class="form-control text-center fw-bold" inputmode="none" placeholder="Arahkan scanner ke QR NIK Perakitan..." autocomplete="off" onpaste="return false;">
                        <small class="text-muted d-block mt-1 text-center">Hanya menerima input dari scanner (tidak bisa ketik manual).</small>
                    </div>
                    <div id="pkCameraBox" class="d-none">
                        <div id="pkCameraReader" style="width: 100%; border-radius: 8px; overflow: hidden;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            function escapeHtml(str) {
                if (!str) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            window.pkInitialPollDone = false;
            var pkInitialCallbacks = [];
            window.onPkInitialPollReady = function(cb) {
                if (window.pkInitialPollDone) { cb(); }
                else { pkInitialCallbacks.push(cb); }
            };
            function markPkInitialPollDone() {
                if (window.pkInitialPollDone) return;
                window.pkInitialPollDone = true;
                while (pkInitialCallbacks.length > 0) {
                    try { pkInitialCallbacks.shift()(); } catch (e) {}
                }
            }

            function pollPartKurangNotifications() {
                $.ajax({
                    url: "{{ route('member.part-kurang.active-notifications') }}",
                    type: "GET",
                    dataType: "json",
                    cache: false,
                    data: { _t: new Date().getTime() },
                    success: function(res) {
                        if (!res || !res.notifications) return;
                        var container = $('#partKurangToastContainer');
                        var activeIdsOnServer = {};

                        res.notifications.forEach(function(item) {
                            activeIdsOnServer[item.id] = true;

                            var toastElId = 'pk_toast_' + item.id;
                            if ($('#' + toastElId).length === 0) {
                                var catBadge = '';
                                var cat = (item.category || 'kurang').toLowerCase();
                                if (cat === 'kosong') {
                                    catBadge = '<span class="badge bg-danger text-white"><i class="fas fa-times-circle me-1"></i>Kosong</span>';
                                } else if (cat === 'salah') {
                                    catBadge = '<span class="badge text-white" style="background-color: #6f42c1;"><i class="fas fa-exclamation-circle me-1"></i>Salah</span>';
                                } else if (cat === 'ng') {
                                    catBadge = '<span class="badge bg-dark text-white"><i class="fas fa-ban me-1"></i>NG</span>';
                                } else {
                                    catBadge = '<span class="badge bg-warning text-dark"><i class="fas fa-exclamation-triangle me-1"></i>Kurang</span>';
                                }

                                var html = '' +
                                    '<div class="part-kurang-toast shadow" id="' + toastElId + '">' +
                                    '  <div class="part-kurang-toast-header">' +
                                    '    <div class="d-flex align-items-center gap-2">' +
                                    '      ' + catBadge +
                                    '      <small class="text-muted fw-bold">' + escapeHtml(item.sequence_no) + ' (' + escapeHtml(item.area) + ')</small>' +
                                    '    </div>' +
                                    '  </div>' +
                                    '  <div class="part-kurang-toast-body">' +
                                    '    <div class="d-flex align-items-center mb-1 text-dark">' +
                                    '      <i class="fas fa-user-circle text-secondary me-2 fs-5"></i>' +
                                    '      <div>' +
                                    '        <strong class="d-block text-dark" style="font-size: 0.95rem;">' + escapeHtml(item.reporter_name) + '</strong>' +
                                    '        <small class="text-muted"><i class="far fa-clock me-1"></i>' + escapeHtml(item.comment_time) + '</small>' +
                                    '      </div>' +
                                    '    </div>' +
                                    '    <div class="comment-text">' + escapeHtml(item.comment) + '</div>' +
                                    '    <button type="button" class="btn btn-success btn-sm w-100 mt-2 fw-bold btn-scan-receive-pk" data-id="' + item.id + '">' +
                                    '      <i class="fas fa-qrcode me-1"></i>Scan QR NIK Terima' +
                                    '    </button>' +
                                    '  </div>' +
                                    '</div>';

                                container.append(html);
                            }
                        });

                        // Hapus toast di DOM jika sudah tidak pending atau sudah di-dismiss di database
                        $('.part-kurang-toast').each(function() {
                            var tid = $(this).attr('id').replace('pk_toast_', '');
                            if (!activeIdsOnServer[tid]) {
                                $(this).fadeOut(300, function() { $(this).remove(); });
                            }
                        });

                        // Kelola suara notifikasi part kurang (pause suara marshalling jika ada notif aktif)
                        if (res.notifications.length > 0) {
                            window.hasActivePartKurangNotif = true;
                            if (typeof window.pauseMarshallingSound === 'function') {
                                window.pauseMarshallingSound();
                            }
                            var firstNotif = res.notifications[0];
                            if (activePkSoundId !== firstNotif.id) {
                                startPkNotifSound(firstNotif);
                            }
                        } else {
                            stopPkNotifSound();
                            window.hasActivePartKurangNotif = false;
                            if (typeof window.resumeMarshallingSound === 'function') {
                                window.resumeMarshallingSound();
                            }
                        }
                        markPkInitialPollDone();
                    },
                    error: function(err) {
                        markPkInitialPollDone();
                        console.warn('Gagal memuat notifikasi part kurang:', err);
                    }
                });
            }

            // Event handler klik tombol tutup pada toast (disimpan langsung ke database)
            $(document).on('click', '#partKurangToastContainer .btn-close', function(e) {
                e.preventDefault();
                var id = $(this).data('id');

                var toast = $('#pk_toast_' + id);
                toast.css({
                    opacity: 0,
                    transform: 'translateY(-20px) scale(0.95)'
                });
                setTimeout(function() {
                    toast.remove();
                }, 300);

                // Simpan status penutupan ke database
                var dismissUrl = "{{ route('member.part-kurang.dismiss', ':id') }}".replace(':id', id);
                $.ajax({
                    url: dismissUrl,
                    type: "POST",
                    dataType: "json",
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    error: function(err) {
                        console.warn('Gagal menyimpan penutupan notifikasi ke database:', err);
                    }
                });
            });

            // Jalankan polling pertama kali dan ulangi setiap 5 detik
            $(document).ready(function() {
                // Bersihkan cache lama localStorage jika ada
                try { localStorage.removeItem('dismissed_pk_ids'); } catch(e) {}

                pollPartKurangNotifications();
                setInterval(pollPartKurangNotifications, 5000);
            });

            // --- Sound Notifikasi Part Kurang (Part + Kategori + Lokasi Rak + Qty + Box) ---
            var activePkSoundId = null;
            var pkSoundLoopTimer = null;
            var pkSoundCharTimer = null;
            var pkCurrentAudio = null;
            var pkAudioCache = {};

            function stopPkNotifSound() {
                activePkSoundId = null;
                if (pkSoundLoopTimer) { clearTimeout(pkSoundLoopTimer); pkSoundLoopTimer = null; }
                if (pkSoundCharTimer) { clearTimeout(pkSoundCharTimer); pkSoundCharTimer = null; }
                if (pkCurrentAudio) { pkCurrentAudio.pause(); pkCurrentAudio.currentTime = 0; pkCurrentAudio = null; }
            }

            function pkNumberToTokens(n) {
                n = parseInt(n, 10);
                if (isNaN(n) || n < 0) return [];
                if (n <= 11 || n === 100 || n === 1000) return [String(n)];
                if (n < 20) return [String(n % 10), 'belas'];
                if (n < 100) {
                    var p = Math.floor(n / 10), s = n % 10;
                    return s === 0 ? [String(p), 'puluh'] : [String(p), 'puluh', String(s)];
                }
                if (n < 200) return ['100'].concat(pkNumberToTokens(n - 100));
                if (n < 1000) {
                    var r = Math.floor(n / 100), rem = n % 100;
                    var res = [String(r), 'ratus'];
                    return rem > 0 ? res.concat(pkNumberToTokens(rem)) : res;
                }
                return String(n).split('');
            }

            function pkParseLocTokens(seg) {
                var tokens = [];
                var parts = String(seg || '').match(/\d+|[a-zA-Z]/g) || [];
                parts.forEach(function(p) {
                    if (/^\d+$/.test(p)) {
                        var n = parseInt(p, 10);
                        tokens = tokens.concat(n <= 999999 ? pkNumberToTokens(n) : p.split(''));
                    } else {
                        tokens.push(p.toLowerCase());
                    }
                });
                return tokens;
            }

            function pkPlayTokens(tokens, idx, theme, speed, onDone) {
                if (activePkSoundId === null) return;
                if (pkSoundCharTimer) { clearTimeout(pkSoundCharTimer); pkSoundCharTimer = null; }
                if (pkCurrentAudio) { pkCurrentAudio.pause(); pkCurrentAudio.currentTime = 0; }
                if (idx >= tokens.length) {
                    if (onDone) onDone();
                    return;
                }
                var ch = tokens[idx];
                var key = (theme ? theme + '_' : 'root_') + ch;
                if (!pkAudioCache[key]) {
                    var src = theme
                        ? (window.SoundCache ? window.SoundCache.getUrl(theme, ch) : '{{ asset("assets/sounds") }}/' + theme + '/' + ch + '.mp3')
                        : '{{ asset("assets/sounds") }}/' + ch + '.mp3';
                    var a = new Audio(src);
                    a.preload = 'auto';
                    pkAudioCache[key] = a;
                }
                var audio = pkAudioCache[key];
                audio.playbackRate = speed || 1.0;
                audio.preservesPitch = true;
                audio.currentTime = 0;
                pkCurrentAudio = audio;

                var next = function() { pkPlayTokens(tokens, idx + 1, theme, speed, onDone); };
                var start = function() {
                    var p = audio.play();
                    var onPlayed = function() {
                        var dur = audio.duration;
                        if (!dur || dur === Infinity || isNaN(dur)) {
                            audio.onended = next;
                        } else {
                            audio.onended = null;
                            var ms = ((dur * 0.72) / audio.playbackRate) * 1000;
                            pkSoundCharTimer = setTimeout(function() {
                                audio.pause();
                                pkSoundCharTimer = null;
                                next();
                            }, ms);
                        }
                    };
                    if (p !== undefined) p.then(onPlayed).catch(function() { /* autoplay blocked */ });
                    else onPlayed();
                };
                if (audio.duration && audio.duration !== Infinity) start();
                else { audio.onloadedmetadata = start; audio.onerror = next; }
            }

            function parsePkComment(comment, category) {
                var c = String(comment || '');
                var locMatch = c.match(/^([^,]+)/);
                var loc = locMatch ? locMatch[1].trim().replace(/^[a-zA-Z]+/, '') : '';
                var boxMatch = c.match(/Box:\s*([A-Za-z0-9]+)/i);
                var box = boxMatch ? boxMatch[1].trim().toLowerCase() : '';
                var qtyMatch = c.match(/Qty:\s*(\d+)/i);
                var qty = qtyMatch ? qtyMatch[1] : '';
                var cat = String(category || 'kurang').toLowerCase();
                var catTokens = [cat];
                return { loc: loc, box: box, qty: qty, catTokens: catTokens };
            }

            function startPkNotifSound(item) {
                stopPkNotifSound();
                activePkSoundId = item.id;
                var info = parsePkComment(item.comment, item.category);

                function loopOnce() {
                    if (activePkSoundId !== item.id) return;
                    // 1. "part" + kategori (langsung di folder assets/sounds/)
                    pkPlayTokens(['part'], 0, '', 1.2, function() {
                        pkPlayTokens(info.catTokens, 0, '', 1.2, function() {
                            // 2. Nomor rak (Location_Rack)
                            var playLoc = function(done) {
                                if (!info.loc) { done(); return; }
                                if (info.loc.indexOf('-') !== -1) {
                                    var segs = info.loc.split('-');
                                    pkPlayTokens(pkParseLocTokens(segs[0]), 0, 'notif', 1.5, function() {
                                        pkSoundLoopTimer = setTimeout(function() {
                                            pkPlayTokens(pkParseLocTokens(segs.slice(1).join('-')), 0, 'notif', 1.5, done);
                                        }, 50);
                                    });
                                } else {
                                    pkPlayTokens(pkParseLocTokens(info.loc), 0, 'notif', 1.5, done);
                                }
                            };
                            pkSoundLoopTimer = setTimeout(function() {
                                playLoc(function() {
                                    // 3. Qty (notif) + Box (notif/box)
                                    pkSoundLoopTimer = setTimeout(function() {
                                        var qtyTok = info.qty ? pkNumberToTokens(info.qty) : [];
                                        pkPlayTokens(qtyTok, 0, 'notif', 1.5, function() {
                                            var boxTok = info.box ? info.box.split('') : [];
                                            pkSoundLoopTimer = setTimeout(function() {
                                                pkPlayTokens(boxTok, 0, 'notif/box', 1.0, function() {
                                                    pkSoundLoopTimer = setTimeout(loopOnce, 700);
                                                });
                                            }, 150);
                                        });
                                    }, 150);
                                });
                            }, 150);
                        });
                    });
                }

                if (window.SoundCache && typeof window.SoundCache.onReady === 'function') {
                    window.SoundCache.onReady(loopOnce);
                } else {
                    loopOnce();
                }
            }

            // Scan QR NIK Member Perakitan untuk konfirmasi part kurang sudah diterima
            var activePkId = null;
            var pkModalEl = document.getElementById('scanPerakitanNikModal');
            var pkModal = pkModalEl ? new bootstrap.Modal(pkModalEl) : null;
            var pkHtml5Qr = null;
            var pkCameraRunning = false;
            var pkLastKeyTime = 0;
            var pkScannerChars = 0;

            function stopPkCamera() {
                if (pkHtml5Qr && pkCameraRunning) {
                    pkHtml5Qr.stop().then(function() { pkCameraRunning = false; }).catch(function() { pkCameraRunning = false; });
                }
            }

            function submitPkReceiveNik(nik) {
                nik = $.trim(String(nik || '').split(';')[0]);
                if (!nik || !activePkId) return;
                stopPkCamera();

                var receiveUrl = "{{ route('member.part-kurang.receive', ':id') }}".replace(':id', activePkId);
                $.ajax({
                    url: receiveUrl,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        nik: nik
                    },
                    success: function(res) {
                        if (pkModal) pkModal.hide();
                        $('#pk_toast_' + activePkId).fadeOut(300, function() { $(this).remove(); });
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1600, showConfirmButton: false });
                    },
                    error: function(xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'QR NIK tidak valid.';
                        Swal.fire({ icon: 'error', title: 'Gagal', text: msg, confirmButtonColor: '#F36494' }).then(function() {
                            if (!$('#pkScannerBox').hasClass('d-none')) {
                                $('#pkNikScannerInput').val('').focus();
                            }
                        });
                    }
                });
            }

            $(document).on('click', '.btn-scan-receive-pk', function() {
                activePkId = $(this).data('id');
                $('#pkNikScannerInput').val('');
                pkScannerChars = 0;
                $('#pkBtnModeScanner').trigger('click');
                if (pkModalEl) $(pkModalEl).appendTo('body');
                if (pkModal) pkModal.show();
            });

            if (pkModalEl) {
                pkModalEl.addEventListener('shown.bs.modal', function() {
                    if (!$('#pkScannerBox').hasClass('d-none')) {
                        $('#pkNikScannerInput').focus();
                    }
                });
                pkModalEl.addEventListener('hidden.bs.modal', function() {
                    stopPkCamera();
                });
            }

            // Cegah ketik manual: gunakan event input (aman untuk Android/Bluetooth scanner) + Enter
            $('#pkNikScannerInput').on('input', function() {
                var now = Date.now();
                if (pkLastKeyTime && (now - pkLastKeyTime) > 150) {
                    var v = $(this).val();
                    // Jika ketikan lambat (manual), reset ke karakter terakhir saja
                    $(this).val(v.slice(-1));
                    pkScannerChars = 1;
                } else {
                    pkScannerChars++;
                }
                pkLastKeyTime = now;
            });

            $('#pkNikScannerInput').on('keydown', function(e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                    var val = $.trim($(this).val());
                    $(this).val('');
                    pkScannerChars = 0;
                    pkLastKeyTime = 0;
                    if (val.length >= 2) {
                        submitPkReceiveNik(val);
                    }
                }
            });

            $('#pkBtnModeScanner').on('click', function() {
                stopPkCamera();
                $(this).addClass('active');
                $('#pkBtnModeCamera').removeClass('active');
                $('#pkCameraBox').addClass('d-none');
                $('#pkScannerBox').removeClass('d-none');
                $('#pkNikScannerInput').val('').focus();
            });

            $('#pkBtnModeCamera').on('click', function() {
                $(this).addClass('active');
                $('#pkBtnModeScanner').removeClass('active');
                $('#pkScannerBox').addClass('d-none');
                $('#pkCameraBox').removeClass('d-none');

                function startPkCam() {
                    if (pkCameraRunning) return;
                    if (!pkHtml5Qr) pkHtml5Qr = new Html5Qrcode('pkCameraReader');
                    pkHtml5Qr.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 220, height: 220 } },
                        function(decodedText) {
                            if (decodedText) submitPkReceiveNik(decodedText);
                        },
                        function() {}
                    ).then(function() {
                        pkCameraRunning = true;
                    }).catch(function() {
                        Swal.fire({ icon: 'error', title: 'Kamera Gagal', text: 'Tidak dapat membuka kamera. Gunakan Scanner.', confirmButtonColor: '#F36494' });
                        $('#pkBtnModeScanner').trigger('click');
                    });
                }

                if (typeof Html5Qrcode === 'undefined') {
                    $.getScript("{{ asset('assets/js/plugin/html5-qrcode.min.js') }}", startPkCam);
                } else {
                    startPkCam();
                }
            });
        })();
    </script>
    @endif

    @yield('script')
</body>
</html>
