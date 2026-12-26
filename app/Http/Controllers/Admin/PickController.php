<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminPick;
use App\Models\Record;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PickController extends Controller
{
    public function index()
    {
        $areas = [
            'main_line'  => 'Main Line (M)',
            'sub_assy'   => 'Sub Assy (M)',
            'inspeksi'   => 'Inspeksi (I)',
            'mowcol'     => 'Mowcol (E)',
            'transmisi'  => 'Transmisi (W)',
            'front_axle' => 'Front Axle (W)',
            'sub_engine' => 'Sub Engine (W)',
        ];
        $today = Carbon::today()->format('Y-m-d');

        return view('admin.pick.index', compact('areas', 'today'));
    }

    public function records()
    {
        $areas = [
            'main_line'  => 'Main Line (M)',
            'sub_assy'   => 'Sub Assy (M)',
            'inspeksi'   => 'Inspeksi (I)',
            'mowcol'     => 'Mowcol (E)',
            'transmisi'  => 'Transmisi (W)',
            'front_axle' => 'Front Axle (W)',
            'sub_engine' => 'Sub Engine (W)',
        ];
        $today = Carbon::today()->format('Y-m-d');

        return view('admin.pick.records', compact('areas', 'today'));
    }

    public function data(Request $request)
    {
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $area = $request->input('area', 'ALL');

        $query = AdminPick::query()->orderBy('picked_at', 'desc')->orderBy('id', 'desc');

        if ($date !== '') {
            $query->whereDate('picked_at', $date);
        }
        if ($area !== '' && $area !== 'ALL') {
            $query->where('area', $area);
        }

        $picks = $query->get()->map(function ($p, $i) {
            return [
                'no' => $i + 1,
                'picked_at' => $p->picked_at,
                'area' => $p->area,
                'sequence_no' => $p->sequence_no,
                'production_date' => $p->production_date,
                'type_tractor' => $p->type_tractor,
                'sync_message' => $p->sync_message ?? '-',
            ];
        });

        return response()->json(['picks' => $picks]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'area' => 'required|string',
            'qr_code' => 'required|string',
        ]);

        $area = trim((string) $request->input('area'));
        $qrRaw = trim((string) $request->input('qr_code'));
        $parts = array_map('trim', explode(';', $qrRaw));

        if (count($parts) < 3) {
            return response()->json([
                'success' => false,
                'message' => 'Format QR tidak valid. Harus dipisah dengan ";" (Sequence;Production Date;Type Tractor).',
            ], 422);
        }

        $sequence = $parts[0];
        $productionDate = $parts[1];
        $typeTractor = $parts[2];
        $now = Carbon::now()->format('Y-m-d H:i:s');

        $record = Record::create([
            'Sequence_No_Record' => $sequence,
            'Production_Date' => $productionDate,
            'Type_Tractor' => $typeTractor,
            'Id_User' => auth('admin')->id(),
            'Time_Record' => $now,
        ]);

        $scanResultMsg = '';
        try {
            $response = Http::connectTimeout(3)->timeout(8)->post('http://192.168.173.201/iseki_scan/api/auto-request-picking', [
                'type_tractor' => $typeTractor,
                'area' => $area,
            ]);
            if ($response->successful()) {
                $json = $response->json();
                $scanResultMsg = $json['message'] ?? 'Auto request diproses.';
            } else {
                $scanResultMsg = 'Gagal menghubungi iseki_scan (HTTP ' . $response->status() . ').';
                Log::error('auto-request-picking failed (admin pick)', ['status' => $response->status(), 'body' => $response->body()]);
            }
        } catch (\Throwable $e) {
            $scanResultMsg = 'Error menghubungi iseki_scan: ' . $e->getMessage();
            Log::error('auto-request-picking exception (admin pick): ' . $e->getMessage());
        }

        AdminPick::create([
            'area' => $area,
            'sequence_no' => $sequence,
            'production_date' => $productionDate,
            'type_tractor' => $typeTractor,
            'qr_raw' => $qrRaw,
            'id_admin' => auth('admin')->id(),
            'picked_at' => $now,
            'sync_message' => $scanResultMsg,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Record Pick tersimpan (Seq: $sequence, Traktor: $typeTractor). $scanResultMsg",
            'record' => $record,
        ]);
    }
}
