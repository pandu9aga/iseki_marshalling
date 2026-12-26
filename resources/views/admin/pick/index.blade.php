@extends('layouts.main')

@section('content')
<div class="container">
<div class="page-inner">
    <div class="page-header">
        <h4 class="page-title">Admin Pick &amp; Auto Request</h4>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Scan QR Pick</div>
                </div>
                <div class="card-body">
                    <form id="adminPickForm">
                        @csrf
                        <div class="form-group">
                            <label for="pickArea">Pilih Area</label>
                            <select id="pickArea" name="area" class="form-control" required>
                                @foreach($areas as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="pickQr" class="d-block text-wrap" style="white-space: normal; word-break: break-word;">Scan QR Code (Sequence;Production Date;Type Tractor)</label>
                            <input type="text" id="pickQr" name="qr_code" class="form-control" placeholder="Scan atau ketik QR..." autofocus required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block" id="btnSubmitPick">
                            <i class="fas fa-save mr-1"></i> Proses Pick
                        </button>
                    </form>
                    <div id="pickResult" class="mt-3"></div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('adminPickForm').addEventListener('submit', function(e) {
    e.preventDefault();
    var btn = document.getElementById('btnSubmitPick');
    var resultBox = document.getElementById('pickResult');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...';

    fetch('{{ route("admin.pick.store") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            area: document.getElementById('pickArea').value,
            qr_code: document.getElementById('pickQr').value
        })
    })
    .then(r => r.json().then(data => ({ ok: r.ok, data })))
    .then(({ ok, data }) => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save mr-1"></i> Proses Pick';
        if (ok && data.success) {
            resultBox.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
            document.getElementById('pickQr').value = '';
            document.getElementById('pickQr').focus();
        } else {
            resultBox.innerHTML = '<div class="alert alert-danger">' + (data.message || 'Gagal memproses.') + '</div>';
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save mr-1"></i> Proses Pick';
        resultBox.innerHTML = '<div class="alert alert-danger">Terjadi kesalahan jaringan.</div>';
    });
});
</script>
@endpush
