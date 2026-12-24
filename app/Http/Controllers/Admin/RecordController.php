<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Record;
use App\Models\Record_List;
use App\Models\Type;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class RecordController extends Controller
{
    private function canDeleteRecord(): bool
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin) {
            return false;
        }
        $name = strtolower(trim($admin->name));
        return in_array($name, ['aga', 'saiful'], true);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Record::with(['recordLists', 'member'])
                ->withExists(['pendings as has_pending' => fn ($q) => $q->whereNull('Resumed_At')])
                ->orderBy('Time_Record', 'desc');

            if ($request->filled('filter_date')) {
                $data->whereDate('Time_Record', $request->filter_date);
            }
            if ($request->filled('filter_member')) {
                $data->where('Id_User', $request->filter_member);
            }
            if ($request->filled('filter_area')) {
                $data->where('Area', $request->filter_area);
            }
            if ($request->filled('filter_type')) {
                $data->where('Type', $request->filter_type);
            }
            if ($request->filled('filter_scan_order')) {
                $data->where('Scan_Order', $request->filter_scan_order);
            }

            $canDelete = $this->canDeleteRecord();

            // nama helper: satu query rifa per request DataTable (bukan per baris)
            $names = null;

            return datatables($data)
                ->addIndexColumn()
                ->addColumn('member_name', function ($row) use (&$names) {
                    $label = e($row->member ? $row->member->nama : '-');
                    if ($row->scannersSummary()->where('role', 'Helper')->isEmpty()) {
                        return $label;
                    }
                    $names ??= DB::connection('rifa')->table('employees')->pluck('nama', 'id');

                    return $label . '<br><small class="text-muted">Dibantu: ' . e($row->helpersLabel($names)) . '</small>';
                })
                ->addColumn('status', function ($row) {
                    $total = $row->recordLists->count();
                    $completed = $row->recordLists->whereNotNull('Time_Record')->count();
                    return "$completed / $total" . ($row->has_pending ? ' <span class="badge bg-warning text-dark">Pending</span>' : '');
                })
                ->addColumn('avg_part_time', function ($row) {
                    return $row->formatAvgPartDuration();
                })
                ->editColumn('Area', function($record) {
                    return $record->Area ? ucwords(str_replace('_', ' ', $record->Area)) : '-';
                })
                ->addColumn('scan_order_badge', function ($row) {
                    $isBox = ($row->Scan_Order ?? 'sequence') === 'box';
                    return $isBox
                        ? '<span class="badge bg-info text-dark">Box</span>'
                        : '<span class="badge bg-secondary">Daisha</span>';
                })
                ->addColumn('remark', function ($row) {
                    return $row->Remark ? '<span title="'.e($row->Remark).'">'.e(\Illuminate\Support\Str::limit($row->Remark, 40)).'</span>' : '-';
                })
                ->addColumn('action', function ($row) use ($canDelete) {
                    if ($canDelete) {
                        return '<button type="button" class="btn btn-danger btn-sm delete-btn" data-id="'.$row->Id_Record.'" title="Delete Record"><i class="fas fa-trash"></i></button>';
                    }
                    return '-';
                })
                ->rawColumns(['member_name', 'status', 'scan_order_badge', 'remark', 'action'])
                ->make(true);
        }

        $members = Member::orderBy('nama')->get();
        $types = Type::orderBy('Type')->get();
        $areas = Record::select('Area')->distinct()->whereNotNull('Area')->orderBy('Area')->pluck('Area');
        $canDelete = $this->canDeleteRecord();

        return view('admin.records.index', compact('members', 'types', 'areas', 'canDelete'));
    }

    public function show($id)
    {
        $record = Record::with(['recordLists', 'member'])->findOrFail($id);
        // Assigned_To NULL = pemilik record; selain itu helper yang men-scan
        $names = DB::connection('rifa')->table('employees')
            ->whereIn('id', $record->recordLists->pluck('Assigned_To')->push($record->Id_User)->filter()->unique())->pluck('nama', 'id');
        $record->recordLists->each(fn ($l) => $l->Scanner = $names[$l->Assigned_To ?? $record->Id_User] ?? '-');
        $record->avg_part_duration = $record->formatAvgPartDuration();
        return response()->json($record);
    }

    public function destroy($id)
    {
        if (!$this->canDeleteRecord()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses untuk menghapus record.'
            ], 403);
        }

        $record = Record::findOrFail($id);

        DB::transaction(function () use ($record) {
            $recordLists = Record_List::where('Id_Record', $record->Id_Record)->get();
            foreach ($recordLists as $rl) {
                if ($rl->Image_Ng && file_exists(public_path($rl->Image_Ng))) {
                    @unlink(public_path($rl->Image_Ng));
                }
            }
            Record_List::where('Id_Record', $record->Id_Record)->delete();
            \App\Models\PartKurang::where('id_record', $record->Id_Record)->delete();
            $record->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Record successfully deleted.'
        ]);
    }

    public function ngList(Request $request)
    {
        if ($request->ajax()) {
            $data = \App\Models\NgRackLog::with(['record', 'recordList', 'member'])
                ->orderBy('created_at', 'desc');

            if ($request->filled('filter_date')) {
                $data->whereDate('created_at', $request->filter_date);
            }
            if ($request->filled('filter_member')) {
                $data->where('id_user', $request->filter_member);
            }
            if ($request->filled('filter_area')) {
                $data->whereHas('record', function ($q) use ($request) {
                    $q->where('Area', $request->filter_area);
                });
            }
            if ($request->filled('filter_type')) {
                $data->whereHas('record', function ($q) use ($request) {
                    $q->where('Type', $request->filter_type);
                });
            }

            return datatables($data)
                ->addIndexColumn()
                ->addColumn('member_name', function ($row) {
                    return $row->member ? $row->member->nama : '-';
                })
                ->addColumn('sequence_record', function ($row) {
                    return $row->record ? $row->record->Sequence_No_Record : '-';
                })
                ->addColumn('production_date', function ($row) {
                    return $row->record ? $row->record->Production_Date_Record : '-';
                })
                ->addColumn('type_record', function ($row) {
                    return $row->record ? $row->record->Type : '-';
                })
                ->addColumn('area_record', function ($row) {
                    return $row->record ? ucwords(str_replace('_', ' ', $row->record->Area)) : '-';
                })
                ->addColumn('Code_Part', function ($row) {
                    return $row->recordList ? $row->recordList->Code_Part : '-';
                })
                ->addColumn('Name_Part', function ($row) {
                    return $row->recordList ? $row->recordList->Name_Part : '-';
                })
                ->addColumn('Box', function ($row) {
                    return $row->recordList ? $row->recordList->Box : '-';
                })
                ->addColumn('expected_location_rack', function ($row) {
                    static $locCache = [];
                    $code = strtoupper(trim((string) $row->expected_code_rack));
                    $loc = $row->recordList ? $row->recordList->Location_Rack : null;
                    if (!$loc && $code !== '') {
                        if (!array_key_exists($code, $locCache)) {
                            $locCache[$code] = DB::table('marshallings')->where('Code_Rack', $code)->value('Location_Rack');
                        }
                        $loc = $locCache[$code];
                    }
                    return $loc ?: '-';
                })
                ->addColumn('scanned_location_rack', function ($row) {
                    static $locCache = [];
                    $code = strtoupper(trim((string) $row->scanned_code_rack));
                    $loc = null;
                    if ($code !== '') {
                        if (!array_key_exists($code, $locCache)) {
                            $locCache[$code] = DB::table('marshallings')->where('Code_Rack', $code)->value('Location_Rack');
                        }
                        $loc = $locCache[$code];
                    }
                    return $loc ?: '-';
                })
                ->addColumn('time_record', function ($row) {
                    return $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '-';
                })
                ->make(true);
        }

        $members = Member::orderBy('nama')->get();
        $types = Type::orderBy('Type')->get();
        $areas = Record::select('Area')->distinct()->whereNotNull('Area')->orderBy('Area')->pluck('Area');

        return view('admin.records.ng', compact('members', 'types', 'areas'));
    }

    public function ngStats(Request $request)
    {
        $query = \App\Models\NgRackLog::query();

        if ($request->filled('filter_date')) {
            $query->whereDate('created_at', $request->filter_date);
        }
        if ($request->filled('filter_member')) {
            $query->where('id_user', $request->filter_member);
        }
        if ($request->filled('filter_area')) {
            $query->whereHas('record', function ($q) use ($request) {
                $q->where('Area', $request->filter_area);
            });
        }
        if ($request->filled('filter_type')) {
            $query->whereHas('record', function ($q) use ($request) {
                $q->where('Type', $request->filter_type);
            });
        }

        $counts = $query->selectRaw('id_user, COUNT(*) as total')
            ->groupBy('id_user')
            ->orderByDesc('total')
            ->pluck('total', 'id_user');

        if ($counts->isEmpty()) {
            return response()->json(['members' => []]);
        }

        $employees = DB::connection('rifa')->table('employees')
            ->whereIn('id', $counts->keys()->all())
            ->get(['id', 'nik', 'nama', 'photo_employee'])
            ->keyBy('id');

        $photoBase = '/iseki_rifa/public/photo_employee';
        $members = $counts->map(function ($total, $userId) use ($employees, $photoBase) {
            $emp = $employees->get($userId);
            return [
                'id'    => $userId,
                'nik'   => $emp ? $emp->nik : '-',
                'nama'  => $emp ? $emp->nama : 'Unknown',
                'photo' => ($emp && $emp->photo_employee) ? $photoBase . '/' . $emp->photo_employee : null,
                'total' => (int) $total,
            ];
        })->values();

        return response()->json(['members' => $members]);
    }

    public function exportNg(Request $request)
    {
        $query = \App\Models\NgRackLog::with(['record', 'recordList', 'member'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('filter_date')) {
            $query->whereDate('created_at', $request->filter_date);
        }
        if ($request->filled('filter_member')) {
            $query->where('id_user', $request->filter_member);
        }
        if ($request->filled('filter_area')) {
            $query->whereHas('record', function ($q) use ($request) {
                $q->where('Area', $request->filter_area);
            });
        }
        if ($request->filled('filter_type')) {
            $query->whereHas('record', function ($q) use ($request) {
                $q->where('Type', $request->filter_type);
            });
        }

        $rows = $query->get();
        $locCache = [];
        $getLoc = function (?string $code, ?string $fromRecordList = null) use (&$locCache) {
            if ($fromRecordList) {
                return $fromRecordList;
            }
            $c = strtoupper(trim((string) $code));
            if ($c === '') {
                return '-';
            }
            if (!array_key_exists($c, $locCache)) {
                $locCache[$c] = DB::table('marshallings')->where('Code_Rack', $c)->value('Location_Rack');
            }
            return $locCache[$c] ?: '-';
        };

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $headers = [
            'No', 'Member', 'Seq', 'Type',
            'Rak Seharusnya (Code)', 'Rak Seharusnya (Number)',
            'Rak Ter-scan (Code)', 'Rak Ter-scan (Number)',
            'Code Part', 'Name Part', 'Box', 'Area', 'Date', 'Time Record',
        ];
        $sheet->fromArray($headers, null, 'A1');

        $rIdx = 2;
        foreach ($rows as $i => $row) {
            $sheet->fromArray([
                $i + 1,
                $row->member ? $row->member->nama : '-',
                $row->record ? $row->record->Sequence_No_Record : '-',
                $row->record ? $row->record->Type : '-',
                $row->expected_code_rack,
                $getLoc($row->expected_code_rack, $row->recordList ? $row->recordList->Location_Rack : null),
                $row->scanned_code_rack,
                $getLoc($row->scanned_code_rack),
                $row->recordList ? $row->recordList->Code_Part : '-',
                $row->recordList ? $row->recordList->Name_Part : '-',
                $row->recordList ? $row->recordList->Box : '-',
                $row->record ? ucwords(str_replace('_', ' ', $row->record->Area)) : '-',
                $row->record ? $row->record->Production_Date_Record : '-',
                $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '-',
            ], null, 'A' . $rIdx);
            $rIdx++;
        }

        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getStyle('A1:N1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F36494'],
            ],
        ]);
        $sheet->setAutoFilter('A1:N' . max(1, $rIdx - 1));
        $sheet->getSheetView()->setZoomScale(80);

        $filename = 'ng_salah_scan_rak_' . ($request->filter_date ?: date('Y-m-d')) . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function ngDetail($recordListId)
    {
        $recordList = Record_List::with('record.member')->findOrFail($recordListId);
        return response()->json($recordList);
    }

    public function approveNg($recordListId)
    {
        $recordList = Record_List::findOrFail($recordListId);
        $recordList->update([
            'Status_Ng' => 'ng_ok',
        ]);

        return response()->json(['success' => true, 'status' => 'ng_ok']);
    }

    public function reportEmptyList(Request $request)
    {
        if ($request->ajax()) {
            $data = Record_List::with(['record.member'])
                ->whereNotNull('Report_Empty')
                ->orderBy('Report_Empty', 'desc');

            if ($request->filled('filter_date')) {
                $data->whereDate('Report_Empty', $request->filter_date);
            }

            return datatables($data)
                ->addIndexColumn()
                ->addColumn('member_name', function ($row) {
                    return $row->record && $row->record->member ? $row->record->member->nama : '-';
                })
                ->addColumn('sequence_record', function ($row) {
                    return $row->record ? $row->record->Sequence_No_Record : '-';
                })
                ->addColumn('production_date', function ($row) {
                    return $row->record ? $row->record->Production_Date_Record : '-';
                })
                ->addColumn('type_record', function ($row) {
                    return $row->record ? $row->record->Type : '-';
                })
                ->addColumn('area_record', function ($row) {
                    return $row->record ? ucwords(str_replace('_', ' ', $row->record->Area)) : '-';
                })
                ->addColumn('report_empty_time', function ($row) {
                    return $row->Report_Empty ? \Carbon\Carbon::parse($row->Report_Empty)->format('d/m/Y H:i') : '-';
                })
                ->addColumn('reporter_nik', function ($row) {
                    return $row->Reporter_Nik ?? '-';
                })
                ->addColumn('report_comment', function ($row) {
                    return $row->Report_Comment ? e($row->Report_Comment) : '-';
                })
                ->make(true);
        }

        $today = now()->format('Y-m-d');
        return view('admin.records.report-empty', compact('today'));
    }

    public function carouselData(Request $request)
    {
        $date = $request->date ?: now()->format('Y-m-d');
        $photoBase = '/iseki_rifa/public/photo_employee';

        $items = Record_List::with(['record.member'])
            ->whereNotNull('Report_Empty')
            ->whereDate('Report_Empty', $date)
            ->orderBy('Report_Empty', 'desc')
            ->get()
            ->map(function ($rl) use ($photoBase) {
                $memberPhoto = null;
                $reporterPhoto = null;
                if ($rl->record && $rl->record->member) {
                    $memberPhoto = $rl->record->member->photo_employee ? $photoBase . '/' . $rl->record->member->photo_employee : null;
                }
                if ($rl->Reporter_Nik) {
                    $reporter = DB::connection('rifa')->table('employees')->where('nik', $rl->Reporter_Nik)->first(['nama', 'photo_employee']);
                    $reporterPhoto = $reporter && $reporter->photo_employee ? $photoBase . '/' . $reporter->photo_employee : null;
                }
                return [
                    'Id_Record_List' => $rl->Id_Record_List,
                    'Code_Part'      => $rl->Code_Part,
                    'Name_Part'      => $rl->Name_Part,
                    'Code_Rack'      => $rl->Code_Rack,
                    'Box'            => $rl->Box,
                    'Qty'            => $rl->Qty,
                    'Difference'     => $rl->Difference,
                    'sequence'       => $rl->record ? $rl->record->Sequence_No_Record : '-',
                    'production_date' => $rl->record ? $rl->record->Production_Date_Record : '-',
                    'type'           => $rl->record ? $rl->record->Type : '-',
                    'area'           => $rl->record ? ucwords(str_replace('_', ' ', $rl->record->Area)) : '-',
                    'member'         => $rl->record && $rl->record->member ? $rl->record->member->nama : '-',
                    'member_photo'   => $memberPhoto,
                    'reporter_nik'   => $rl->Reporter_Nik ?? '-',
                    'reporter_name'  => $rl->Reporter_Nik ? (DB::connection('rifa')->table('employees')->where('nik', $rl->Reporter_Nik)->value('nama') ?? $rl->Reporter_Nik) : '-',
                    'reporter_photo' => $reporterPhoto,
                    'report_empty'   => $rl->Report_Empty ? \Carbon\Carbon::parse($rl->Report_Empty)->format('d/m/Y H:i') : '-',
                    'report_comment' => $rl->Report_Comment ?? '-',
                ];
            });

        return response()->json($items);
    }

    public function emptyPart(Request $request)
    {
        if ($request->ajax()) {
            $data = Record_List::with(['record.member'])
                ->where('Is_Empty', 1)
                ->orderBy('Time_Record', 'desc');

            if ($request->filled('filter_date')) {
                $data->whereHas('record', function ($q) use ($request) {
                    $q->whereDate('Time_Record', $request->filter_date);
                });
            }
            if ($request->filled('filter_member')) {
                $data->whereHas('record', function ($q) use ($request) {
                    $q->where('Id_User', $request->filter_member);
                });
            }
            if ($request->filled('filter_area')) {
                $data->whereHas('record', function ($q) use ($request) {
                    $q->where('Area', $request->filter_area);
                });
            }
            if ($request->filled('filter_type')) {
                $data->whereHas('record', function ($q) use ($request) {
                    $q->where('Type', $request->filter_type);
                });
            }

            $data->where('Is_Empty', 1);

            return datatables($data)
                ->addIndexColumn()
                ->addColumn('member_name', function ($row) {
                    return $row->record && $row->record->member ? $row->record->member->nama : '-';
                })
                ->addColumn('sequence_record', function ($row) {
                    return $row->record ? $row->record->Sequence_No_Record : '-';
                })
                ->addColumn('production_date', function ($row) {
                    return $row->record ? $row->record->Production_Date_Record : '-';
                })
                ->addColumn('type_record', function ($row) {
                    return $row->record ? $row->record->Type : '-';
                })
                ->addColumn('area_record', function ($row) {
                    return $row->record ? ucwords(str_replace('_', ' ', $row->record->Area)) : '-';
                })
                ->addColumn('time_record', function ($row) {
                    return $row->Time_Record ?? '-';
                })
                ->make(true);
        }

        $members = Member::orderBy('nama')->get();
        $types = Type::orderBy('Type')->get();
        $areas = Record::select('Area')->distinct()->whereNotNull('Area')->orderBy('Area')->pluck('Area');

        return view('admin.records.empty-part', compact('members', 'types', 'areas'));
    }

    public function partKurangList(Request $request)
    {
        if ($request->ajax()) {
            $data = \App\Models\PartKurang::with(['member', 'record'])
                ->orderBy('comment_time', 'desc');

            if ($request->filled('filter_date')) {
                $data->whereDate('comment_time', $request->filter_date);
            }

            if ($request->filled('member_id')) {
                $data->where('id_user', $request->member_id);
            }

            if ($request->filled('reporter_nik')) {
                $data->where('perakitan_nik', $request->reporter_nik);
            }

            if ($request->filled('filter_status')) {
                if ($request->filter_status === 'diterima' || $request->filter_status === 'oke') {
                    $data->where('status', 'oke');
                } elseif ($request->filter_status === 'pending') {
                    $data->where('status', 'pending');
                }
            }

            if ($request->filled('filter_category')) {
                $data->where('category', $request->filter_category);
            }

            return datatables($data)
                ->addIndexColumn()
                ->addColumn('member_name', function ($row) {
                    return $row->member ? $row->member->nama : '-';
                })
                ->addColumn('sequence_record', function ($row) {
                    return $row->sequence_no ?? '-';
                })
                ->addColumn('time_record', function ($row) {
                    return ($row->record && $row->record->Time_Record)
                        ? \Carbon\Carbon::parse($row->record->Time_Record)->format('d/m/Y H:i')
                        : '-';
                })
                ->addColumn('type_record', function ($row) {
                    return $row->type ?? '-';
                })
                ->addColumn('area_record', function ($row) {
                    return ucwords(str_replace('_', ' ', $row->area ?? '-'));
                })
                ->addColumn('comment_time', function ($row) {
                    return $row->comment_time ? $row->comment_time->format('d/m/Y H:i') : '-';
                })
                ->addColumn('reporter_nik', function ($row) {
                    return $row->perakitan_nik ?? '-';
                })
                ->addColumn('reporter_name', function ($row) {
                    if (!$row->perakitan_nik) return '-';
                    return DB::connection('rifa')->table('employees')->where('nik', $row->perakitan_nik)->value('nama') ?? $row->perakitan_nik;
                })
                ->addColumn('category_badge', function ($row) {
                    $cat = strtolower($row->category ?? 'kurang');
                    if ($cat === 'kosong') {
                        return '<span class="badge bg-danger">Kosong</span>';
                    } elseif ($cat === 'salah') {
                        return '<span class="badge bg-purple text-white" style="background-color:#6f42c1;">Salah</span>';
                    } elseif ($cat === 'ng') {
                        return '<span class="badge bg-dark text-white">NG</span>';
                    }
                    return '<span class="badge bg-warning text-dark">Kurang</span>';
                })
                ->addColumn('comment', function ($row) {
                    $lines = array_map(fn ($s) => e(trim($s)), explode(',', (string) $row->comment));
                    if (strtolower($row->category ?? 'kurang') === 'kurang' && $row->id_record) {
                        $parts = explode(',', (string) $row->comment);
                        $codeRack = isset($parts[1]) ? strtoupper(trim($parts[1])) : '';
                        $box = preg_match('/Box:\s*([A-Za-z0-9]+)/i', (string) $row->comment, $bm) ? strtoupper(trim($bm[1])) : '';
                        if ($codeRack !== '') {
                            static $qtyCache = [];
                            $cacheKey = $row->id_record . '|' . $codeRack . '|' . $box;
                            if (!array_key_exists($cacheKey, $qtyCache)) {
                                $qtyCache[$cacheKey] = DB::table('record_lists')
                                    ->where('Id_Record', $row->id_record)
                                    ->where('Code_Rack', $codeRack)
                                    ->when($box !== '', fn ($q) => $q->where('Box', $box))
                                    ->value('Qty');
                            }
                            if ($qtyCache[$cacheKey] !== null && !empty($lines)) {
                                $lastIdx = count($lines) - 1;
                                $lines[$lastIdx] .= ' - ' . e($qtyCache[$cacheKey]);
                            }
                        }
                    }
                    return '<div style="font-size:11.5px; line-height:1.25;">' . implode('<br>', $lines) . '</div>';
                })
                ->addColumn('part_name', function ($row) {
                    static $partNameCache = [];
                    $parts = explode(',', (string) $row->comment);
                    $codeRack = isset($parts[1]) ? strtoupper(trim($parts[1])) : '';
                    if ($codeRack === '') {
                        return '-';
                    }
                    $cacheKey = ($row->id_record ?? '0') . '|' . $codeRack;
                    if (array_key_exists($cacheKey, $partNameCache)) {
                        return $partNameCache[$cacheKey];
                    }
                    $name = null;
                    if ($row->id_record) {
                        $name = DB::table('record_lists')
                            ->where('Id_Record', $row->id_record)
                            ->where('Code_Rack', $codeRack)
                            ->value('Name_Part');
                    }
                    if (!$name) {
                        $name = DB::table('marshallings')
                            ->where('Code_Rack', $codeRack)
                            ->value('Name_Part');
                    }
                    return $partNameCache[$cacheKey] = $name ?: '-';
                })
                ->addColumn('status_badge', function ($row) {
                    if ($row->status === 'oke') {
                        return '<span class="badge bg-success">Oke / Diterima</span>';
                    }
                    return '<span class="badge bg-warning text-dark">Pending</span>';
                })
                ->rawColumns(['category_badge', 'comment', 'status_badge'])
                ->make(true);
        }

        // Ambil daftar member marshalling yang ada di part_kurangs untuk opsi filter dropdown
        $memberUserIds = \App\Models\PartKurang::whereNotNull('id_user')->distinct()->pluck('id_user');
        $marshallingMembers = \App\Models\Member::whereIn('id', $memberUserIds)->get(['id', 'nama', 'nik']);

        // Ambil daftar perakitan yang ada di part_kurangs dari rifa
        $reporterNiks = \App\Models\PartKurang::whereNotNull('perakitan_nik')->distinct()->pluck('perakitan_nik');
        $reporters = DB::connection('rifa')
            ->table('employees')
            ->whereIn('nik', $reporterNiks)
            ->get(['nik', 'nama']);

        // Ambil daftar member marshalling terdaftar per area beserta foto dan nama
        $photoBase = '/iseki_rifa/public/photo_employee';
        $memberAreas = \App\Models\MemberArea::orderBy('area')->orderBy('nik')->get();
        $uniqueNiks = $memberAreas->pluck('nik')->unique();
        $employeesByNik = DB::connection('rifa')->table('employees')
            ->whereIn('nik', $uniqueNiks)
            ->get(['id', 'nik', 'nama', 'photo_employee'])
            ->keyBy('nik');

        $today = now()->format('Y-m-d');
        $memberStats = $this->calculateMemberAreaStats($uniqueNiks, $employeesByNik, $today);

        $membersByArea = [];
        foreach ($memberAreas as $ma) {
            $emp = $employeesByNik->get($ma->nik);
            if (!$emp) continue;

            $areaKey = $ma->area;
            if (!isset($membersByArea[$areaKey])) {
                $membersByArea[$areaKey] = [];
            }

            // Cegah duplikasi member dalam area yang sama
            if (!isset($membersByArea[$areaKey][$emp->nik])) {
                $stat = $memberStats[$emp->nik] ?? [
                    'unit_selesai' => 0, 'part_selesai' => 0,
                    'part_kurang' => 0, 'part_kosong' => 0, 'part_salah' => 0, 'part_ng' => 0,
                ];
                $membersByArea[$areaKey][$emp->nik] = [
                    'id'           => $emp->id,
                    'nik'          => $emp->nik,
                    'nama'         => $emp->nama,
                    'photo'        => $emp->photo_employee ? $photoBase . '/' . $emp->photo_employee : null,
                    'unit_selesai' => $stat['unit_selesai'],
                    'part_selesai' => $stat['part_selesai'],
                    'part_kurang'  => $stat['part_kurang'],
                    'part_kosong'  => $stat['part_kosong'],
                    'part_salah'      => $stat['part_salah'],
                    'part_ng'         => $stat['part_ng'],
                    'total_kesalahan' => ($stat['part_kurang'] ?? 0) + ($stat['part_kosong'] ?? 0) + ($stat['part_salah'] ?? 0),
                ];
            }
        }

        // Urutkan member per area berdasarkan total_kesalahan terbanyak (descending)
        foreach ($membersByArea as $areaKey => $list) {
            uasort($list, fn ($a, $b) => ($b['total_kesalahan'] ?? 0) <=> ($a['total_kesalahan'] ?? 0));
            $membersByArea[$areaKey] = $list;
        }

        // 1. Perolehan unit (record) yang selesai hari ini (berdasarkan waktu part terakhir):
        $todayDoneRecords = count($this->completedRecordIdsForDate($today));

        // 2. Jumlah keseluruhan record list (part yang actual discan hari ini)
        $todayRecordListsCount = Record_List::whereNotNull('Time_Record')
            ->whereBetween('Time_Record', [$today . ' 00:00:00', $today . ' 23:59:59'])
            ->count();

        // 3. Jumlah per kategori hari ini (dari tabel part_kurangs pada hari ini)
        $todayCats = \App\Models\PartKurang::whereDate('comment_time', $today)
            ->selectRaw('LOWER(COALESCE(category, "kurang")) as cat, COUNT(*) as total')
            ->groupBy('cat')
            ->pluck('total', 'cat');

        $todayPartSalahCount = (int) ($todayCats['salah'] ?? 0);
        $todayPartKurangCount = (int) ($todayCats['kurang'] ?? 0);
        $todayPartKosongCount = (int) ($todayCats['kosong'] ?? 0);
        $todayPartNgCount = (int) ($todayCats['ng'] ?? 0);

        return view('admin.records.part-kurang', compact(
            'marshallingMembers',
            'reporters',
            'today',
            'membersByArea',
            'todayDoneRecords',
            'todayRecordListsCount',
            'todayPartSalahCount',
            'todayPartKurangCount',
            'todayPartKosongCount',
            'todayPartNgCount'
        ));
    }

    private function dashboardRecordIdsForDate(string $date): array
    {
        $today = now()->format('Y-m-d');
        $startOfDay = $date . ' 00:00:00';
        $endOfDay = $date . ' 23:59:59';

        $candidateIds = DB::table('record_lists')
            ->whereBetween('Time_Record', [$startOfDay, $endOfDay])
            ->distinct()
            ->pluck('Id_Record');

        $matchedIds = $candidateIds->isEmpty()
            ? collect()
            : DB::table('record_lists')
                ->select('Id_Record')
                ->whereIn('Id_Record', $candidateIds)
                ->groupBy('Id_Record')
                ->havingRaw('MAX(Time_Record) BETWEEN ? AND ?', [$startOfDay, $endOfDay])
                ->pluck('Id_Record');

        if ($date === $today) {
            $inProgressIds = DB::table('record_lists')
                ->whereNull('Time_Record')
                ->distinct()
                ->pluck('Id_Record');
            return $matchedIds->merge($inProgressIds)->unique()->values()->all();
        }

        return $matchedIds->all();
    }

    private function completedRecordIdsForDate(string $date): array
    {
        $startOfDay = $date . ' 00:00:00';
        $endOfDay = $date . ' 23:59:59';

        $candidateIds = DB::table('record_lists')
            ->whereBetween('Time_Record', [$startOfDay, $endOfDay])
            ->distinct()
            ->pluck('Id_Record');

        if ($candidateIds->isEmpty()) {
            return [];
        }

        return DB::table('record_lists')
            ->select('Id_Record')
            ->whereIn('Id_Record', $candidateIds)
            ->groupBy('Id_Record')
            ->havingRaw('SUM(CASE WHEN Time_Record IS NULL THEN 1 ELSE 0 END) = 0')
            ->havingRaw('MAX(Time_Record) BETWEEN ? AND ?', [$startOfDay, $endOfDay])
            ->pluck('Id_Record')
            ->all();
    }

    private function calculateMemberAreaStats($uniqueNiks, $employeesByNik, ?string $date = null): array
    {
        $stats = [];
        $employeeIds = [];
        $nikByEmpId = [];

        foreach ($uniqueNiks as $nik) {
            $stats[$nik] = [
                'unit_selesai' => 0,
                'part_selesai' => 0,
                'part_kurang'  => 0,
                'part_kosong'  => 0,
                'part_salah'   => 0,
                'part_ng'      => 0,
            ];
            $emp = $employeesByNik->get($nik);
            if ($emp) {
                $employeeIds[] = $emp->id;
                $nikByEmpId[$emp->id] = $nik;
            }
        }

        if (empty($employeeIds)) {
            return $stats;
        }

        // 1. Unit selesai per member (berdasarkan waktu part terakhir)
        if (!empty($date)) {
            $completedIds = $this->completedRecordIdsForDate($date);
            $records = empty($completedIds)
                ? collect()
                : Record::whereIn('Id_Record', $completedIds)->whereIn('Id_User', $employeeIds)->get(['Id_Record', 'Id_User']);
            foreach ($records as $r) {
                $nik = $nikByEmpId[$r->Id_User] ?? null;
                if ($nik && isset($stats[$nik])) {
                    $stats[$nik]['unit_selesai']++;
                }
            }
        } else {
            $records = Record::with('recordLists')->whereIn('Id_User', $employeeIds)->get();
            foreach ($records as $r) {
                if ($r->recordLists->isNotEmpty() && $r->recordLists->every(fn($rl) => $rl->Time_Record !== null)) {
                    $nik = $nikByEmpId[$r->Id_User] ?? null;
                    if ($nik && isset($stats[$nik])) {
                        $stats[$nik]['unit_selesai']++;
                    }
                }
            }
        }

        // 2. Part selesai per member: jumlah item recordLists yang actual discan pada tanggal terpilih
        $partsQuery = DB::table('record_lists')
            ->join('records', 'records.Id_Record', '=', 'record_lists.Id_Record')
            ->whereNotNull('record_lists.Time_Record')
            ->where(function ($q) use ($employeeIds) {
                $q->whereIn('record_lists.Assigned_To', $employeeIds)
                  ->orWhere(function ($q2) use ($employeeIds) {
                      $q2->whereNull('record_lists.Assigned_To')
                         ->whereIn('records.Id_User', $employeeIds);
                  });
            });
        if (!empty($date)) {
            $partsQuery->whereBetween('record_lists.Time_Record', [$date . ' 00:00:00', $date . ' 23:59:59']);
        }
        $partCounts = $partsQuery
            ->selectRaw('COALESCE(record_lists.Assigned_To, records.Id_User) as scanner_id, COUNT(*) as total')
            ->groupBy('scanner_id')
            ->pluck('total', 'scanner_id');

        foreach ($partCounts as $scannerId => $total) {
            $nik = $nikByEmpId[$scannerId] ?? null;
            if ($nik && isset($stats[$nik])) {
                $stats[$nik]['part_selesai'] += (int) $total;
            }
        }

        // 3. Part kurang per member: dari tabel part_kurangs
        $pkQuery = \App\Models\PartKurang::where(function ($q) use ($employeeIds, $uniqueNiks) {
            $q->whereIn('id_user', $employeeIds)
              ->orWhereIn('member_nik', $uniqueNiks);
        });
        if (!empty($date)) {
            $pkQuery->whereDate('comment_time', $date);
        }
        $partKurangItems = $pkQuery->get(['id_user', 'member_nik', 'category']);

        foreach ($partKurangItems as $pk) {
            $nik = null;
            if ($pk->member_nik && isset($stats[$pk->member_nik])) {
                $nik = $pk->member_nik;
            } elseif ($pk->id_user && isset($nikByEmpId[$pk->id_user])) {
                $nik = $nikByEmpId[$pk->id_user];
            }
            if ($nik && isset($stats[$nik])) {
                $cat = strtolower($pk->category ?? 'kurang');
                if ($cat === 'kosong') {
                    $stats[$nik]['part_kosong']++;
                } elseif ($cat === 'salah') {
                    $stats[$nik]['part_salah']++;
                } elseif ($cat === 'ng') {
                    $stats[$nik]['part_ng']++;
                } else {
                    $stats[$nik]['part_kurang']++;
                }
            }
        }

        return $stats;
    }

    public function partKurangStats(Request $request)
    {
        $date = $request->filter_date;

        // 1. Perolehan unit (record) yang selesai pada tanggal filter (berdasarkan waktu part terakhir)
        if (!empty($date)) {
            $doneRecords = count($this->completedRecordIdsForDate($date));
        } else {
            $doneRecords = Record::with('recordLists')
                ->get()
                ->filter(fn($r) => $r->recordLists->isNotEmpty() && $r->recordLists->every(fn($rl) => $rl->Time_Record !== null))
                ->count();
        }

        // 2. Jumlah keseluruhan record list (part yang actual discan pada tanggal filter)
        $recordListsQuery = Record_List::whereNotNull('Time_Record');
        if (!empty($date)) {
            $recordListsQuery->whereBetween('Time_Record', [$date . ' 00:00:00', $date . ' 23:59:59']);
        }
        $recordListsCount = $recordListsQuery->count();

        // 3. Jumlah per kategori pada tanggal filter
        $catQuery = \App\Models\PartKurang::query();
        if (!empty($date)) {
            $catQuery->whereDate('comment_time', $date);
        }
        $catCounts = $catQuery
            ->selectRaw('LOWER(COALESCE(category, "kurang")) as cat, COUNT(*) as total')
            ->groupBy('cat')
            ->pluck('total', 'cat');

        $partKurangCount = (int) ($catCounts['kurang'] ?? 0);
        $partKosongCount = (int) ($catCounts['kosong'] ?? 0);
        $partSalahCount = (int) ($catCounts['salah'] ?? 0);
        $partNgCount = (int) ($catCounts['ng'] ?? 0);
        $totalKategoriCount = $partKurangCount + $partKosongCount + $partSalahCount;

        // 4. Hitung statistik per member
        $memberAreas = \App\Models\MemberArea::orderBy('area')->orderBy('nik')->get();
        $uniqueNiks = $memberAreas->pluck('nik')->unique();
        $employeesByNik = DB::connection('rifa')->table('employees')
            ->whereIn('nik', $uniqueNiks)
            ->get(['id', 'nik', 'nama', 'photo_employee'])
            ->keyBy('nik');

        $memberStats = $this->calculateMemberAreaStats($uniqueNiks, $employeesByNik, $date);

        return response()->json([
            'success'            => true,
            'date'               => $date,
            'done_records'       => number_format($doneRecords),
            'record_lists_count' => number_format($recordListsCount),
            'part_kurang_count'    => number_format($partKurangCount),
            'part_kosong_count'    => number_format($partKosongCount),
            'part_salah_count'     => number_format($partSalahCount),
            'part_ng_count'        => number_format($partNgCount),
            'total_kategori_count' => number_format($totalKategoriCount),
            'member_stats'       => $memberStats,
        ]);
    }

    public function exportPartKurang(Request $request)
    {
        $query = \App\Models\PartKurang::with(['member', 'record'])
            ->orderBy('comment_time', 'asc');

        $date = $request->filter_date;
        if (!empty($date)) {
            $query->whereDate('comment_time', $date);
        }

        if ($request->filled('member_id')) {
            $query->where('id_user', $request->member_id);
        }

        if ($request->filled('reporter_nik')) {
            $query->where('perakitan_nik', $request->reporter_nik);
        }

        if ($request->filled('filter_status')) {
            if ($request->filter_status === 'diterima' || $request->filter_status === 'oke') {
                $query->where('status', 'oke');
            } elseif ($request->filter_status === 'pending') {
                $query->where('status', 'pending');
            }
        }

        if ($request->filled('filter_category')) {
            $query->where('category', $request->filter_category);
        }

        $items = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheetTitle = !empty($date) ? 'Part Kurang ' . $date : 'Part Kurang Semua';
        $sheet->setTitle(substr($sheetTitle, 0, 31));

        // Title & Period (Merged so Column A is not stretched by title text)
        $sheet->setCellValue('A1', 'LAPORAN PART KURANG');
        $sheet->mergeCells('A1:E1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $periodText = !empty($date) ? \Carbon\Carbon::parse($date)->translatedFormat('d F Y') : 'Semua Tanggal';
        $sheet->setCellValue('A2', 'Tanggal: ' . $periodText);
        $sheet->mergeCells('A2:E2');
        $sheet->getStyle('A2')->getFont()->setSize(11);

        // Header Table (Kolom Kategori di K, Catatan di L, Status di M, Waktu Diterima di N)
        $headers = [
            'A4' => 'No',
            'B4' => 'Member Marshalling',
            'C4' => 'Seq Record',
            'D4' => 'Prod Date',
            'E4' => 'Type Traktor',
            'F4' => 'Area',
            'G4' => 'Waktu Marshalling',
            'H4' => 'Waktu Komentar',
            'I4' => 'Reporter NIK',
            'J4' => 'Reporter Nama',
            'K4' => 'Kategori',
            'L4' => 'Catatan Part Kurang',
            'M4' => 'Status',
            'N4' => 'Waktu Diterima',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        // Header style
        $sheet->getStyle('A4:N4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E91E63'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(26);

        // Data Rows
        $row = 5;
        $no = 1;
        foreach ($items as $item) {
            $reporterName = '-';
            if ($item->perakitan_nik) {
                $reporterName = DB::connection('rifa')
                    ->table('employees')
                    ->where('nik', $item->perakitan_nik)
                    ->value('nama') ?? $item->perakitan_nik;
            }

            $marshallingTime = ($item->record && $item->record->Time_Record) 
                ? \Carbon\Carbon::parse($item->record->Time_Record)->format('d/m/Y H:i') 
                : '-';

            $commentTime = $item->comment_time ? $item->comment_time->format('d/m/Y H:i') : '-';
            $receivedTime = $item->received_time ? $item->received_time->format('d/m/Y H:i') : '-';
            $statusLabel = ($item->status === 'oke') ? 'Sudah Diterima' : 'Pending';
            $categoryLabel = strtoupper($item->category ?? 'KURANG');

            $sheet->setCellValue('A' . $row, $no);
            $sheet->setCellValue('B' . $row, $item->member ? $item->member->nama : '-');
            $sheet->setCellValue('C' . $row, $item->sequence_no ?? '-');
            $sheet->setCellValue('D' . $row, $item->production_date ?? '-');
            $sheet->setCellValue('E' . $row, $item->type ?? '-');
            $sheet->setCellValue('F' . $row, ucwords(str_replace('_', ' ', $item->area ?? '-')));
            $sheet->setCellValue('G' . $row, $marshallingTime);
            $sheet->setCellValue('H' . $row, $commentTime);
            $sheet->setCellValue('I' . $row, $item->perakitan_nik ?? '-');
            $sheet->setCellValue('J' . $row, $reporterName);
            $sheet->setCellValue('K' . $row, $categoryLabel);
            $sheet->setCellValue('L' . $row, $item->comment ?? '-');
            $sheet->setCellValue('M' . $row, $statusLabel);
            $sheet->setCellValue('N' . $row, $receivedTime);

            // Center alignment for some columns
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$row}:E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$row}:I{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("M{$row}:N{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Category color
            if ($categoryLabel === 'KOSONG') {
                $sheet->getStyle("K{$row}")->getFont()->getColor()->setRGB('DC3545');
                $sheet->getStyle("K{$row}")->getFont()->setBold(true);
            } elseif ($categoryLabel === 'SALAH') {
                $sheet->getStyle("K{$row}")->getFont()->getColor()->setRGB('6F42C1');
                $sheet->getStyle("K{$row}")->getFont()->setBold(true);
            } else {
                $sheet->getStyle("K{$row}")->getFont()->getColor()->setRGB('D39E00');
                $sheet->getStyle("K{$row}")->getFont()->setBold(true);
            }

            // Status background
            if ($item->status === 'oke') {
                $sheet->getStyle("M{$row}")->getFont()->getColor()->setRGB('198754');
                $sheet->getStyle("M{$row}")->getFont()->setBold(true);
            } else {
                $sheet->getStyle("M{$row}")->getFont()->getColor()->setRGB('D39E00');
                $sheet->getStyle("M{$row}")->getFont()->setBold(true);
            }

            $row++;
            $no++;
        }

        $lastRow = max(5, $row - 1);

        // Auto-fit column widths
        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Table Borders
        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D3D3D3'],
                ],
            ],
        ];
        $sheet->getStyle("A4:N{$lastRow}")->applyFromArray($borderStyle);

        // Outer Border Table Header
        $sheet->getStyle("A4:N4")->applyFromArray([
            'borders' => [
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['rgb' => 'C2185B'],
                ],
            ],
        ]);

        // Aktifkan Filter (AutoFilter) pada setiap header kolom
        $sheet->setAutoFilter("A4:N{$lastRow}");

        $filename = 'Laporan_Part_Kurang_' . ($date ?: 'Semua') . '.xlsx';

        $writer = new Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function partKurangCarousel(Request $request)
    {
        $photoBase = '/iseki_rifa/public/photo_employee';

        // Tampilkan semua part kurang dari tabel part_kurangs yang berstatus pending entah tanggal berapapun
        $items = \App\Models\PartKurang::with(['member', 'record'])
            ->where('status', 'pending')
            ->orderBy('comment_time', 'desc')
            ->get()
            ->map(function ($pk) use ($photoBase) {
                $memberPhoto = null;
                $perakitanPhoto = null;
                $perakitanName = null;
                $memberAudio = null;

                if ($pk->member) {
                    $memberPhoto = $pk->member->photo_employee ? $photoBase . '/' . $pk->member->photo_employee : null;

                    // Ambil audio nama member dari member_areas berdasarkan NIK (dan area jika cocok)
                    $ma = \App\Models\MemberArea::where('nik', $pk->member->nik)
                        ->whereNotNull('audio_name')
                        ->where('audio_name', '!=', '')
                        ->orderByRaw("FIELD(area, '{$pk->area}') DESC")
                        ->first();

                    if ($ma && file_exists(public_path('assets/sounds/members/' . $ma->audio_name))) {
                        $memberAudio = asset('assets/sounds/members/' . $ma->audio_name);
                    }
                }

                if ($pk->perakitan_nik) {
                    $emp = DB::connection('rifa')->table('employees')->where('nik', $pk->perakitan_nik)->first(['nama', 'photo_employee']);
                    if ($emp) {
                        $perakitanName = $emp->nama;
                        $perakitanPhoto = $emp->photo_employee ? $photoBase . '/' . $emp->photo_employee : null;
                    } else {
                        $perakitanName = $pk->perakitan_nik;
                    }
                }

                return [
                    'Id_Record'              => $pk->id_record,
                    'Id_Part_Kurang'         => $pk->id,
                    'sequence'               => $pk->sequence_no,
                    'production_date'        => $pk->production_date,
                    'type'                   => $pk->type,
                    'area'                   => ucwords(str_replace('_', ' ', $pk->area)),
                    'time_record'            => ($pk->record && $pk->record->Time_Record) ? \Carbon\Carbon::parse($pk->record->Time_Record)->format('d/m/Y H:i') : '-',
                    'member_name'            => $pk->member ? $pk->member->nama : '-',
                    'member_nik'             => $pk->member ? ($pk->member->nik ?? '-') : ($pk->member_nik ?? '-'),
                    'member_photo'           => $memberPhoto,
                    'member_audio'           => $memberAudio,
                    'perakitan_comment'      => $pk->comment,
                    'category'               => $pk->category ?? 'kurang',
                    'perakitan_nik'          => $pk->perakitan_nik ?? '-',
                    'perakitan_name'         => $perakitanName ?? ($pk->perakitan_nik ?? '-'),
                    'perakitan_photo'        => $perakitanPhoto,
                    'perakitan_comment_time' => $pk->comment_time ? $pk->comment_time->format('d/m/Y H:i') : '-',
                    'status'                 => $pk->status,
                ];
            });

        return response()->json($items);
    }
}
