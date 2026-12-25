@extends('layouts.main')

@section('content')
<div class="page-inner">
    <div class="page-header">
        <h4 class="page-title">Admin Pick &amp; Auto Request</h4>
    </div>
    <div class="row">
        <div class="col-md-4">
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
                            <label for="pickQr">Scan QR Code (Sequence;Production Date;Type Tractor)</label>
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

        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                    <div class="card-title">List Pick Record</div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                        <input type="date" id="filterPickDate" class="form-control form-control-sm" value="{{ $today }}" style="width: 145px;">
                        <select id="filterPickArea" class="form-control form-control-sm" style="width: 155px;">
                            <option value="ALL">Semua Area</option>
                            @foreach($areas as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover" style="font-size: 13px;">
                            <thead class="thead-light">
                                <tr>
                                    <th class="text-center" style="width: 40px;">No</th>
                                    <th>Waktu</th>
                                    <th>Area</th>
                                    <th>Sequence</th>
                                    <th>Prod Date</th>
                                    <th>Type Tractor</th>
                                    <th>Status Sync</th>
                                </tr>
                            </thead>
                            <tbody id="pickListBody">
                                <tr><td colspan="7" class="text-center text-muted py-3">Memuat data...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function loadPickList() {
    var date = document.getElementById('filterPickDate').value;
    var area = document.getElementById('filterPickArea').value;
    var tbody = document.getElementById('pickListBody');

    fetch('{{ route("admin.pick.data") }}?date=' + encodeURIComponent(date) + '&area=' + encodeURIComponent(area))
        .then(r => r.json())
        .then(res => {
            tbody.innerHTML = '';
            if (!res.picks || res.picks.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3">Belum ada data scan pada tanggal ini.</td></tr>';
                return;
            }
            res.picks.forEach(function(p) {
                tbody.innerHTML += '<tr>' +
                    '<td class="text-center">' + p.no + '</td>' +
                    '<td>' + (p.picked_at || '-') + '</td>' +
                    '<td>' + (p.area || '-') + '</td>' +
                    '<td>' + (p.sequence_no || '-') + '</td>' +
                    '<td>' + (p.production_date || '-') + '</td>' +
                    '<td><strong>' + (p.type_tractor || '-') + '</strong></td>' +
                    '<td><small>' + (p.sync_message || '-') + '</small></td>' +
                    '</tr>';
            });
        })
        .catch(() => {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-3">Gagal memuat data.</td></tr>';
        });
}

document.getElementById('filterPickDate').addEventListener('change', loadPickList);
document.getElementById('filterPickArea').addEventListener('change', loadPickList);
document.addEventListener('DOMContentLoaded', loadPickList);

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
            loadPickList();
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
