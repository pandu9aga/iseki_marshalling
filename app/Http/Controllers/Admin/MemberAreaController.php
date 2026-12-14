<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MemberArea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberAreaController extends Controller
{
    protected $validAreas = ['sub_assy', 'sub_engine', 'transmisi', 'main_line', 'mowcol', 'front_axle', 'inspeksi', 'line_a', 'line_b'];

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $all = MemberArea::orderBy('nik')->orderBy('area')->get();
            $niks = $all->pluck('nik')->unique()->values();
            $names = $niks->isEmpty()
                ? collect()
                : DB::connection('rifa')->table('employees')->whereIn('nik', $niks)->pluck('nama', 'nik');

            $grouped = $all->groupBy('nik')->map(function ($items, $nik) use ($names) {
                $first = $items->first();
                $areasLabel = $items->pluck('area')
                    ->unique()
                    ->map(fn ($a) => ucwords(str_replace('_', ' ', $a)))
                    ->implode(', ');

                $audioItem = $items->first(fn ($i) => $i->audio_name && file_exists(public_path('assets/sounds/members/' . $i->audio_name)));
                if ($audioItem) {
                    $audioUrl = asset('assets/sounds/members/' . $audioItem->audio_name);
                    $audioPreview = '<div class="d-flex align-items-center gap-1">
                        <button type="button" class="btn btn-outline-primary btn-sm play-audio-btn py-0 px-2" data-audio="' . $audioUrl . '" title="Putar Suara">
                            <i class="fas fa-volume-up"></i>
                        </button>
                        <small class="text-muted text-truncate" style="max-width:120px;" title="' . e($audioItem->audio_name) . '">' . e($audioItem->audio_name) . '</small>
                    </div>';
                } else {
                    $audioPreview = '<span class="badge bg-light text-muted border">Belum ada</span>';
                }

                $actionHtml = '<div class="d-flex gap-1">'
                    . '<button type="button" class="btn btn-outline-info btn-sm upload-audio-btn" data-id="' . $first->id . '" data-nik="' . e($nik) . '" title="Upload/Ganti Suara"><i class="fas fa-microphone"></i></button>'
                    . '<button type="button" class="btn btn-danger btn-sm delete-btn" data-id="' . $first->id . '" data-nik="' . e($nik) . '" title="Hapus"><i class="fas fa-trash"></i></button>'
                    . '</div>';

                return [
                    'nik'           => $nik,
                    'member_name'   => $names[$nik] ?? '-',
                    'area'          => $areasLabel,
                    'audio_preview' => $audioPreview,
                    'action'        => $actionHtml,
                ];
            })->values();

            return datatables($grouped)
                ->addIndexColumn()
                ->rawColumns(['audio_preview', 'action'])
                ->make(true);
        }
        return view('admin.member_areas.index', ['validAreas' => $this->validAreas]);
    }

    public function search(Request $request)
    {
        $term = trim($request->query('q', ''));
        if ($term === '') {
            return response()->json([]);
        }

        $members = DB::connection('rifa')
            ->table('employees')
            ->where('nama', 'like', '%' . $term . '%')
            ->limit(15)
            ->get(['id', 'nik', 'nama']);

        return response()->json($members);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nik'   => 'required|string',
            'area'  => 'required',
            'audio' => 'nullable|file|mimes:mp3,wav,ogg,m4a,mpga|max:5120',
        ]);

        $nik = trim($request->input('nik'));
        $rawAreas = $request->input('area');
        $areas = is_array($rawAreas) ? $rawAreas : explode(',', (string) $rawAreas);
        $areas = array_values(array_unique(array_filter(array_map(fn ($a) => trim((string) $a), $areas))));

        if (empty($areas)) {
            return redirect()->back()->with('error', 'Pilih minimal satu Area.');
        }

        foreach ($areas as $a) {
            if (!in_array($a, $this->validAreas)) {
                return redirect()->back()->with('error', 'Area tidak valid: ' . $a);
            }
        }

        $member = DB::connection('rifa')
            ->table('employees')
            ->where('nik', $nik)
            ->first();

        if (!$member) {
            return redirect()->back()->with('error', 'NIK tidak ditemukan di data member.');
        }

        $audioName = null;
        if ($request->hasFile('audio')) {
            $file = $request->file('audio');
            $ext = $file->getClientOriginalExtension();
            $audioName = $nik . '_' . time() . '.' . $ext;
            $dir = public_path('assets/sounds/members');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file->move($dir, $audioName);
        }

        $added = [];
        foreach ($areas as $area) {
            $exists = MemberArea::where('nik', $nik)->where('area', $area)->exists();
            if (!$exists) {
                MemberArea::create([
                    'nik'        => $nik,
                    'area'       => $area,
                    'audio_name' => $audioName,
                ]);
                $added[] = ucwords(str_replace('_', ' ', $area));
            }
        }

        if (empty($added)) {
            return redirect()->back()->with('error', $member->nama . ' sudah terdaftar di semua area yang dipilih.');
        }

        return redirect()->back()->with('success', $member->nama . ' ditambahkan ke area: ' . implode(', ', $added) . '.');
    }

    public function uploadAudio(Request $request, $id)
    {
        $request->validate([
            'audio' => 'required|file|mimes:mp3,wav,ogg,m4a,mpga|max:5120',
        ]);

        $memberArea = MemberArea::findOrFail($id);
        $member = DB::connection('rifa')->table('employees')->where('nik', $memberArea->nik)->first();

        // Hapus file lama jika ada
        if ($memberArea->audio_name && file_exists(public_path('assets/sounds/members/' . $memberArea->audio_name))) {
            @unlink(public_path('assets/sounds/members/' . $memberArea->audio_name));
        }

        $file = $request->file('audio');
        $ext = $file->getClientOriginalExtension() ?: 'mp3';
        $safeName = $member ? preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($member->nama)) : 'member';
        $audioName = $memberArea->nik . '_' . $safeName . '_' . time() . '.' . $ext;
        $file->move(public_path('assets/sounds/members'), $audioName);

        $memberArea->update(['audio_name' => $audioName]);

        return response()->json([
            'success' => true,
            'message' => 'Audio pelafalan nama berhasil diupload.',
            'audio_name' => $audioName,
            'audio_url' => asset('assets/sounds/members/' . $audioName),
        ]);
    }

    public function destroy($id)
    {
        $memberArea = MemberArea::findOrFail($id);
        if ($memberArea->audio_name && file_exists(public_path('assets/sounds/members/' . $memberArea->audio_name))) {
            @unlink(public_path('assets/sounds/members/' . $memberArea->audio_name));
        }
        $memberArea->delete();
        return response()->json(['message' => 'Member area deleted successfully.']);
    }
}