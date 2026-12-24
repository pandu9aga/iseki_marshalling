@extends('layouts.main')

@section('style')
<style>
    #ngTable { font-size: 11px; }
    #ngTable th, #ngTable td { padding: 4px 6px !important; vertical-align: middle; }
    #ngTable th { font-size: 11px; white-space: nowrap; }
    #ngTable .badge { font-size: 10px; padding: 2px 5px; }
</style>
@endsection

@section('content')
<div class="container">
    <div class="page-inner">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h4 class="page-title text-primary mb-0">NG Record List</h4>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label>Date</label>
                        <input type="date" id="filter_date" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}">
                    </div>
                    <div class="col-md-3">
                        <label>Member</label>
                        <select id="filter_member" class="form-control form-control-sm">
                            <option value="">All</option>
                            @foreach($members as $m)
                            <option value="{{ $m->id }}">{{ $m->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Area</label>
                        <select id="filter_area" class="form-control form-control-sm">
                            <option value="">All</option>
                            @foreach($areas as $a)
                            <option value="{{ $a }}">{{ ucwords(str_replace('_', ' ', $a)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Type</label>
                        <select id="filter_type" class="form-control form-control-sm">
                            <option value="">All</option>
                            @foreach($types as $t)
                            <option value="{{ $t->Type }}">{{ $t->Type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 mt-2 d-flex justify-content-end">
                        <button type="button" class="btn btn-success btn-sm fw-bold" onclick="exportNgExcel()">
                            <i class="fas fa-file-excel me-1"></i> Export Excel
                        </button>
                    </div>
                </div>
                <div id="ngMemberCardsWrap" class="d-flex flex-wrap gap-2 mb-3"></div>
                <div class="table-responsive">
                    <table id="ngTable" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th rowspan="2">No</th>
                                <th rowspan="2">Member</th>
                                <th rowspan="2">Seq</th>
                                <th rowspan="2">Type</th>
                                <th colspan="2" class="text-center">Rak Seharusnya</th>
                                <th colspan="2" class="text-center">Rak Ter-scan</th>
                                <th rowspan="2">Code Part</th>
                                <th rowspan="2">Name Part</th>
                                <th rowspan="2">Box</th>
                                <th rowspan="2">Area</th>
                                <th rowspan="2">Date</th>
                                <th rowspan="2">Time Record</th>
                            </tr>
                            <tr>
                                <th>Code</th>
                                <th>Number</th>
                                <th>Code</th>
                                <th>Number</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ngImageModal" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content border border-2 border-danger">
            <div class="modal-header">
                <h5 class="modal-title">NG Image</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center" id="ngImageContent"></div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
    $(document).ready(function() {
        var table = $('#ngTable').DataTable({
            pageLength: 50,
            lengthMenu: [10, 25, 50, 100],
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ url('admin/ng') }}",
                data: function(d) {
                    d.filter_date = $('#filter_date').val();
                    d.filter_member = $('#filter_member').val();
                    d.filter_area = $('#filter_area').val();
                    d.filter_type = $('#filter_type').val();
                }
            },
            columns: [
                {
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row, meta) {
                        var info = meta.settings.json;
                        var total = info ? (info.recordsFiltered || info.recordsTotal || 0) : 0;
                        return total > 0 ? (total - meta.settings._iDisplayStart - meta.row) : data;
                    }
                },
                { data: 'member_name', name: 'member_name' },
                { data: 'sequence_record', name: 'sequence_record' },
                { data: 'type_record', name: 'type_record' },
                { data: 'expected_code_rack', name: 'expected_code_rack' },
                { data: 'expected_location_rack', name: 'expected_location_rack', orderable: false, searchable: false },
                { data: 'scanned_code_rack', name: 'scanned_code_rack' },
                { data: 'scanned_location_rack', name: 'scanned_location_rack', orderable: false, searchable: false },
                { data: 'Code_Part', name: 'Code_Part', orderable: false, searchable: false },
                { data: 'Name_Part', name: 'Name_Part', orderable: false, searchable: false },
                { data: 'Box', name: 'Box', orderable: false, searchable: false },
                { data: 'area_record', name: 'area_record' },
                { data: 'production_date', name: 'production_date' },
                { data: 'time_record', name: 'time_record' }
            ],
            createdRow: function(row, data, dataIndex) {
                $(row).css('cursor', 'pointer');
                $(row).on('click', function() {
                    showNgDetail(data);
                });
            }
        });

        loadNgMemberStats();

        $('#filter_date, #filter_member, #filter_area, #filter_type').on('change', function() {
            table.ajax.reload();
            loadNgMemberStats();
        });
    });

    function loadNgMemberStats() {
        $.getJSON("{{ route('admin.ng.stats') }}", {
            filter_date: $('#filter_date').val() || '',
            filter_member: $('#filter_member').val() || '',
            filter_area: $('#filter_area').val() || '',
            filter_type: $('#filter_type').val() || ''
        }, function(res) {
            var $wrap = $('#ngMemberCardsWrap');
            $wrap.empty();
            var list = (res && res.members) ? res.members : [];
            list.forEach(function(m) {
                var initial = (m.nama || '?').charAt(0).toUpperCase();
                var avatar = m.photo
                    ? '<img src="' + m.photo + '" alt="" style="width:36px;height:36px;border-radius:50%;object-fit:cover;" onerror="this.outerHTML=\'<div class=\\\'rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center fw-bold\\\' style=\\\'width:36px;height:36px;\\\'>' + initial + '</div>\'">'
                    : '<div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center fw-bold" style="width:36px;height:36px;">' + initial + '</div>';

                $wrap.append(
                    '<div class="d-flex align-items-center gap-2 px-3 py-2 border rounded bg-light shadow-sm" style="min-width:210px;">' +
                        avatar +
                        '<div class="flex-grow-1 overflow-hidden">' +
                            '<div class="fw-bold text-dark text-truncate" style="font-size:12px;">' + $('<div>').text(m.nama).html() + '</div>' +
                            '<div class="text-muted" style="font-size:10.5px;">NIK: ' + $('<div>').text(m.nik).html() + '</div>' +
                        '</div>' +
                        '<span class="badge bg-danger rounded-pill fs-6">' + m.total + '</span>' +
                    '</div>'
                );
            });
        });
    }

    function exportNgExcel() {
        var params = $.param({
            filter_date: $('#filter_date').val() || '',
            filter_member: $('#filter_member').val() || '',
            filter_area: $('#filter_area').val() || '',
            filter_type: $('#filter_type').val() || ''
        });
        window.location.href = "{{ route('admin.ng.export') }}?" + params;
    }

    function showNgDetail(data) {
        $.get("{{ url('admin/ng-detail') }}/" + data.Id_Record_List, function(resp) {
            var html = '<div class="border rounded p-2 mb-3 bg-light text-start">';
            html += '<strong>Code Part:</strong> ' + resp.Code_Part + '<br>';
            html += '<strong>Name Part:</strong> ' + resp.Name_Part + '<br>';
            html += '<strong>Expected Qty:</strong> ' + resp.Qty + '<br>';
            html += '<strong>Recorded Qty:</strong> ' + (resp.Qty_Record || '-') + '<br>';
            html += '<strong>Code Rack:</strong> ' + resp.Code_Rack + '<br>';
            html += '<strong>Difference:</strong> ' + (resp.Difference ? resp.Difference.replace(/;/g, '<br>') : '-') + '<br>';
            html += '<strong>Box:</strong> ' + (resp.Box || '-') + '<br>';
            html += '<strong>Mode:</strong> ' + (resp.Mode === 'ai' ? 'AI' : 'Manual');
            if (resp.Image_Ng) {
                html += '</div>';
                html += '<img src="{{ url("") }}/' + resp.Image_Ng + '" class="img-fluid mb-3 border rounded" style="max-height:400px;">';
                html += '<br>';
                html += '<button type="button" class="btn btn-success" onclick="approveNg(' + resp.Id_Record_List + ')"><i class="fas fa-check"></i> Approve (Set OK)</button>';
            } else {
                html += '</div><p class="text-muted">No image available</p>';
            }
            $('#ngImageContent').html(html);
            $('#ngImageModal').modal('show');
        });
    }

    function approveNg(recordListId) {
        if (!confirm('Approve this NG item as OK?')) return;
        $.post("{{ url('admin/record-lists') }}/" + recordListId + "/approve", {
            _token: "{{ csrf_token() }}"
        }, function(response) {
            if (response.success) {
                $('#ngImageModal').modal('hide');
                $('#ngTable').DataTable().ajax.reload();
            }
        });
    }
</script>
@endsection
