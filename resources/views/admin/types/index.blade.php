@extends('layouts.main')

@section('content')
<div class="container">
    <div class="page-inner">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h4 class="page-title text-primary mb-0">Type Traktor</h4>
            <div>
                <button type="button" class="btn btn-info text-white" data-bs-toggle="modal" data-bs-target="#importMarshallingModal"><i class="fas fa-file-import"></i> Import Marshalling List</button>
                <button type="button" class="btn btn-warning text-white" data-bs-toggle="modal" data-bs-target="#importModal"><i class="fas fa-file-import"></i> Import</button>
                <a href="{{ route('admin.types.export') }}" class="btn btn-success"><i class="fas fa-file-excel"></i> Export</a>
                <a href="{{ route('admin.types.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add Type</a>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="typesTable" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kategori (Main Type)</th>
                                <th>Type</th>
                                <th>Location (Area)</th>
                                <th>List Marshalling</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Import Marshalling List Modal -->
<div class="modal fade" id="importMarshallingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('admin.marshallings.import') }}" method="POST" enctype="multipart/form-data" id="importMarshallingForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Import Marshalling List</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">File Excel</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                        <small class="text-muted">
                            Format header: Sequence_No, Type_Tractor, Code_Part, Name_Part, Code_Rack, Difference, Location_Rack, Box, Qty, Mode, Area.<br>
                            Data mulai row 2. Type_Tractor harus sudah ada di master Type.
                        </small>
                    </div>
                    <div id="importMarshallingProgressWrap" class="d-none">
                        <div class="progress" style="height: 22px;">
                            <div id="importMarshallingProgressBar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                        </div>
                        <small id="importMarshallingProgressText" class="d-block mt-2 text-muted"></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" id="importMarshallingCancelBtn" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('admin.types.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Import Types</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">File Excel</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                        <small class="text-muted">Format: 1 kolom (Type), tanpa header. Mulai dari row 1.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

@section('script')
<script>
    $(document).ready(function() {
        var table = $('#typesTable').DataTable({
            pageLength: 50,
            lengthMenu: [10, 25, 50, 100],
            processing: true,
            serverSide: true,
            ajax: "{{ url('admin/types') }}",
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'main_type', name: 'mainType.Main_Type' },
                { data: 'Type', name: 'Type' },
                { data: 'location_areas', name: 'location_areas', orderable: false, searchable: false },
                { data: 'list_marshalling', name: 'marshallings_count', searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });

        $(document).on('click', '.delete-btn', function() {
            var id = $(this).data('id');
            if (confirm('Are you sure?')) {
                $.ajax({
                    url: "{{ url('admin/types') }}/" + id,
                    type: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(res) {
                        table.ajax.reload();
                    }
                });
            }
        });

        // Import Marshalling List dengan progress bar
        var $mForm = $('#importMarshallingForm');
        var $mSubmitBtn = $mForm.find('button[type=submit]');
        var $mBar = $('#importMarshallingProgressBar');
        var $mText = $('#importMarshallingProgressText');
        var mPollTimer = null;
        var mImportRunning = false;

        function setMImportBar(percent, message, state) {
            percent = Math.max(0, Math.min(100, Math.round(percent)));
            $mBar.css('width', percent + '%').attr('aria-valuenow', percent).text(percent + '%');
            $mBar.removeClass('bg-success bg-danger');
            if (state === 'success') $mBar.addClass('bg-success').removeClass('progress-bar-animated progress-bar-striped');
            else if (state === 'error') $mBar.addClass('bg-danger').removeClass('progress-bar-animated progress-bar-striped');
            else $mBar.addClass('progress-bar-animated progress-bar-striped');
            $mText.removeClass('text-muted text-success text-danger')
                .addClass(state === 'success' ? 'text-success' : (state === 'error' ? 'text-danger' : 'text-muted'))
                .text(message || '');
        }

        function setMImportLocked(locked) {
            mImportRunning = locked;
            $mSubmitBtn.prop('disabled', locked);
            $('#importMarshallingCancelBtn, #importMarshallingModal .btn-close').prop('disabled', locked);
            $mForm.find('input[name=file]').prop('disabled', locked);
            $mSubmitBtn.html(locked ? '<i class="fas fa-spinner fa-spin"></i> Mengimport...' : 'Import');
        }

        function stopMPolling() {
            if (mPollTimer) { clearInterval(mPollTimer); mPollTimer = null; }
        }

        $('#importMarshallingModal').on('hide.bs.modal', function(e) {
            if (mImportRunning) e.preventDefault();
        });

        $mForm.on('submit', function(e) {
            e.preventDefault();
            if (mImportRunning) return;
            if (!$mForm.find('input[name=file]')[0].files.length) return;

            var progressId = Date.now() + '-' + Math.random().toString(36).slice(2);
            var formData = new FormData(this);
            formData.append('progress_id', progressId);

            $('#importMarshallingProgressWrap').removeClass('d-none');
            setMImportBar(0, 'Mengunggah file... 0%');
            setMImportLocked(true);

            var uploadDone = false;
            var finished = false;
            var polling = false;

            function startPolling() {
                if (mPollTimer) return;
                mPollTimer = setInterval(function() {
                    if (polling || finished) return;
                    polling = true;
                    $.getJSON("{{ url('admin/marshallings/import-progress') }}/" + progressId)
                        .done(function(res) {
                            if (finished) return;
                            setMImportBar(res.percent || 0, res.message || 'Memproses...');
                        })
                        .always(function() { polling = false; });
                }, 700);
            }

            function finish(ok, message) {
                finished = true;
                stopMPolling();
                setMImportBar(ok ? 100 : $mBar.attr('aria-valuenow'), message, ok ? 'success' : 'error');
                if (ok) {
                    setTimeout(function() { window.location.reload(); }, 800);
                } else {
                    setMImportLocked(false);
                }
            }

            $.ajax({
                url: $mForm.attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                xhr: function() {
                    var xhr = $.ajaxSettings.xhr();
                    if (xhr.upload) {
                        xhr.upload.onprogress = function(ev) {
                            if (!ev.lengthComputable || uploadDone) return;
                            var pct = Math.round(ev.loaded / ev.total * 100);
                            if (pct >= 100) {
                                uploadDone = true;
                                setMImportBar(0, 'Menunggu server memproses...');
                                startPolling();
                            } else {
                                setMImportBar(pct, 'Mengunggah file... ' + pct + '%');
                            }
                        };
                    }
                    return xhr;
                },
                success: function(res) {
                    finish(res.success !== false, res.message || 'Import selesai.');
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Import gagal.';
                    finish(false, msg);
                }
            });
        });
    });
</script>
@endsection
