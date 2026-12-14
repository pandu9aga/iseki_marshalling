@extends('layouts.main')

@section('style')
<style>
    body {
        overflow: hidden;
        position: relative;
    }
    .login-container {
        max-width: 400px;
        margin: 100px auto;
        position: relative;
        z-index: 1;
    }
    .card-header {
        background-color: #f8f9fa;
        border-bottom: 0;
    }
    .sakura {
        position: fixed;
        pointer-events: auto;
        z-index: 0;
        top: -20px;
        border-radius: 50% 0 50% 0;
        opacity: 0.7;
        animation: fall linear infinite;
        transition: transform 0.4s ease, opacity 0.4s ease;
        cursor: default;
    }
    .sakura:hover {
        transform: translate(80px, -60px) rotate(180deg) scale(1.5) !important;
        opacity: 0.2 !important;
        animation: none !important;
        transition: transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.5s ease;
    }

    @keyframes fall {
        0% { transform: translateY(-20px) rotate(0deg) scale(1); opacity: 0.7; }
        100% { transform: translateY(100vh) rotate(720deg) scale(0.3); opacity: 0; }
    }
</style>
@endsection

@section('content')
@php
    $colors = ['#fbb', '#f9a', '#fcc', '#f8a', '#f9b', '#fdd', '#fda', '#faa'];
    $sizes = [8, 9, 10, 11, 12, 13, 14, 15];
@endphp
@for ($i = 0; $i < 333; $i++)
@php
    $left = rand(2, 98);
    $duration = rand(7, 15);
    $delay = rand(0, 10);
    $size = $sizes[array_rand($sizes)];
    $color = $colors[array_rand($colors)];
@endphp
<div class="sakura" style="left:{{ $left }}%;width:{{ $size }}px;height:{{ $size }}px;background:{{ $color }};animation-duration:{{ $duration }}s;animation-delay:{{ $delay }}s;"></div>
@endfor
@php
    $activeTab = session('active_tab', 'member');
@endphp
<div class="login-container">
    <div class="card shadow-sm">
        <div class="card-header text-center pt-4">
            <h3 class="fw-bold text-primary">Login Marshalling</h3>
        </div>
        <div class="card-body">
            @if ($errors->any())
            <div class="alert alert-danger py-2 px-3 mb-3 d-flex align-items-center" role="alert">
                <i class="fas fa-exclamation-triangle me-2 fs-5"></i>
                <div class="small fw-bold">
                    {{ $errors->first() }}
                </div>
            </div>
            @endif

            <ul class="nav nav-pills nav-justified mb-4" id="loginTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'member' ? 'active' : '' }}" id="member-tab" data-bs-toggle="pill" href="#member" role="tab">Marshalling</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'perakitan' ? 'active' : '' }}" id="perakitan-tab" data-bs-toggle="pill" href="#perakitan" role="tab">Perakitan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'admin' ? 'active' : '' }}" id="admin-tab" data-bs-toggle="pill" href="#admin" role="tab">Admin</a>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade {{ $activeTab === 'member' ? 'show active' : '' }}" id="member" role="tabpanel">
                    <div class="mb-3 p-2 border rounded bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="fw-bold text-primary"><i class="fas fa-qrcode me-1"></i>Login Cepat Scan QR</small>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 qr-login-cam-btn" data-target="member">
                                <i class="fas fa-camera me-1"></i>Kamera
                            </button>
                        </div>
                        <input type="text" class="form-control form-control-sm text-center qr-login-scanner" data-target="member" placeholder="Scan QR NIK dengan Scanner..." autocomplete="off" onpaste="return false;">
                        <div id="qrLoginCamWrap_member" class="d-none mt-2">
                            <div id="qrLoginCam_member" style="width:100%; border-radius:6px; overflow:hidden;"></div>
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 mt-1 qr-login-cam-stop" data-target="member">Tutup Kamera</button>
                        </div>
                    </div>
                    <form action="{{ route('login.member') }}" method="POST" id="loginForm_member">
                        @csrf
                        <input type="hidden" name="login_mode" id="loginMode_member" value="manual">
                        <div class="mb-3">
                            <label class="form-label text-primary">NIK</label>
                            <input type="text" name="nik" id="loginNik_member" class="form-control" placeholder="Input NIK" value="{{ $activeTab === 'member' ? old('nik') : '' }}" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-primary">Password</label>
                            <input type="password" name="password" id="loginPass_member" class="form-control" placeholder="Input Password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login Marshalling</button>
                    </form>
                </div>

                <div class="tab-pane fade {{ $activeTab === 'perakitan' ? 'show active' : '' }}" id="perakitan" role="tabpanel">
                    <div class="mb-3 p-2 border rounded bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="fw-bold text-primary"><i class="fas fa-qrcode me-1"></i>Login Cepat Scan QR</small>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 qr-login-cam-btn" data-target="perakitan">
                                <i class="fas fa-camera me-1"></i>Kamera
                            </button>
                        </div>
                        <input type="text" class="form-control form-control-sm text-center qr-login-scanner" data-target="perakitan" placeholder="Scan QR NIK dengan Scanner..." autocomplete="off" onpaste="return false;">
                        <div id="qrLoginCamWrap_perakitan" class="d-none mt-2">
                            <div id="qrLoginCam_perakitan" style="width:100%; border-radius:6px; overflow:hidden;"></div>
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 mt-1 qr-login-cam-stop" data-target="perakitan">Tutup Kamera</button>
                        </div>
                    </div>
                    <form action="{{ route('login.perakitan') }}" method="POST" id="loginForm_perakitan">
                        @csrf
                        <input type="hidden" name="login_mode" id="loginMode_perakitan" value="manual">
                        <div class="mb-3">
                            <label class="form-label text-primary">NIK</label>
                            <input type="text" name="nik" id="loginNik_perakitan" class="form-control" placeholder="Input NIK" value="{{ $activeTab === 'perakitan' ? old('nik') : '' }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-primary">Password</label>
                            <input type="password" name="password" id="loginPass_perakitan" class="form-control" placeholder="Input Password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login Perakitan</button>
                    </form>
                </div>

                <div class="tab-pane fade {{ $activeTab === 'admin' ? 'show active' : '' }}" id="admin" role="tabpanel">
                    <form action="{{ route('login.admin') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label text-primary">Name</label>
                            <input type="text" name="name" class="form-control" placeholder="Input Name" value="{{ old('name') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-primary">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Input Password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login Admin</button>
                    </form>
                </div>
            </div>

            <br>
            {{-- <hr class="my-3 text-muted">
            <div class="text-center">
                <a href="{{ route('public.part-kurang.index') }}" class="btn btn-outline-primary w-100 fw-bold py-2 shadow-sm d-flex align-items-center justify-content-center">
                    <i class="fas fa-clipboard-list fa-lg me-2"></i>Part Kurang
                </a>
                <small class="text-muted d-block mt-1">Input & Penerimaan Part Kurang via Scan QR Member</small>
            </div> --}}
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="{{ asset('assets/js/plugin/html5-qrcode.min.js') }}"></script>
<script>
    (function() {
        var activeScanner = null;
        var activeTarget = null;

        function stopLoginCamera() {
            if (activeScanner) {
                var s = activeScanner;
                activeScanner = null;
                s.stop().catch(function() {});
            }
            if (activeTarget) {
                $('#qrLoginCamWrap_' + activeTarget).addClass('d-none');
                activeTarget = null;
            }
        }

        function submitQrLogin(target, rawText) {
            var nik = $.trim((rawText || '').split(';')[0]);
            if (!nik) return;
            stopLoginCamera();
            $('#loginMode_' + target).val('scan');
            $('#loginNik_' + target).val(nik);
            $('#loginPass_' + target).prop('required', false).val('');
            $('#loginForm_' + target).submit();
        }

        var qrLastKeyTime = 0;
        var qrScannerChars = 0;

        $('.qr-login-scanner').on('keydown', function(e) {
            var now = Date.now();
            if (e.key === 'Enter') {
                e.preventDefault();
                var target = $(this).data('target');
                var val = $(this).val();
                $(this).val('');
                if (qrScannerChars >= 2) {
                    submitQrLogin(target, val);
                }
                qrScannerChars = 0;
                return;
            }
            if (e.key.length === 1) {
                if (qrLastKeyTime && (now - qrLastKeyTime) > 80) {
                    $(this).val('');
                    qrScannerChars = 0;
                }
                qrLastKeyTime = now;
                qrScannerChars++;
            }
        });

        $('.qr-login-cam-btn').on('click', function() {
            var target = $(this).data('target');
            if (activeTarget === target && activeScanner) {
                stopLoginCamera();
                return;
            }
            stopLoginCamera();
            activeTarget = target;
            $('#qrLoginCamWrap_' + target).removeClass('d-none');

            activeScanner = new Html5Qrcode('qrLoginCam_' + target);
            activeScanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 200, height: 200 } },
                function(decodedText) {
                    if (decodedText) submitQrLogin(target, decodedText);
                },
                function() {}
            ).catch(function() {
                stopLoginCamera();
                alert('Tidak dapat membuka kamera. Silakan gunakan Scanner.');
            });
        });

        $('.qr-login-cam-stop').on('click', stopLoginCamera);
        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', stopLoginCamera);
    })();
</script>
@endsection
