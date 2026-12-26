@extends('layouts.main')

@section('content')
<div class="container">
<div class="page-inner">
    <div class="page-header">
        <h4 class="page-title">List Pick Record</h4>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                    <div class="card-title">Riwayat Scan Pick Admin</div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                        <input type="date" id="filterPickDate" class="form-control form-control-sm" value="{{ $today }}" style="width: 150px;">
                        <select id="filterPickArea" class="form-control form-control-sm" style="width: 165px;">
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
</script>
@endpush
