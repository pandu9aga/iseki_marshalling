<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Marshalling;
use App\Models\MemberPerakitan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberPerakitanController extends Controller
{
    protected $validAreas = [];

    public function __construct()
    {
        $this->validAreas = Marshalling::select(['Area', 'Box'])
            ->get()
            ->groupBy('Area')
            ->map(fn ($items) => $items->pluck('Box')->unique()->values()->toArray())
            ->toArray();
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $all = MemberPerakitan::orderBy('nik')->orderBy('area')->orderBy('box')->get();
            $niks = $all->pluck('nik')->unique()->values();
            $names = $niks->isEmpty()
                ? collect()
                : DB::connection('rifa')->table('employees')->whereIn('nik', $niks)->pluck('nama', 'nik');

            $grouped = $all->groupBy('nik')->map(function ($items, $nik) use ($names) {
                $byArea = $items->groupBy('area');
                $areaLines = [];
                $boxLines = [];
                $actionLines = [];

                foreach ($byArea as $area => $areaItems) {
                    $areaLabel = ucwords(str_replace('_', ' ', $area));
                    $boxes = $areaItems->pluck('box')->unique()->sort()->values()->implode(', ');
                    $firstId = $areaItems->first()->id;

                    $areaLines[] = '<div class="py-1 border-bottom">' . e($areaLabel) . '</div>';
                    $boxLines[] = '<div class="py-1 border-bottom">' . e($boxes) . '</div>';
                    $actionLines[] = '<div class="py-1 border-bottom d-flex gap-1">'
                        . '<button type="button" class="btn btn-danger btn-sm delete-btn" data-id="' . $firstId . '" data-nik="' . e($nik) . '" data-area="' . e($area) . '" title="Hapus Area"><i class="fas fa-trash"></i></button>'
                        . '</div>';
                }

                return [
                    'nik'         => $nik,
                    'member_name' => $names[$nik] ?? '-',
                    'area'        => implode('', $areaLines),
                    'box'         => implode('', $boxLines),
                    'action'      => implode('', $actionLines),
                ];
            })->values();

            return datatables($grouped)
                ->addIndexColumn()
                ->rawColumns(['area', 'box', 'action'])
                ->make(true);
        }
        return view('admin.member_perakitans.index', ['validAreas' => $this->validAreas]);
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
            'nik'  => 'required|string',
            'area' => 'required|string',
            'box'  => 'required',
        ]);

        $nik = trim($request->input('nik'));
        $area = trim($request->input('area'));
        $rawBoxes = $request->input('box');
        $boxes = is_array($rawBoxes) ? $rawBoxes : explode(',', (string) $rawBoxes);
        $boxes = array_values(array_unique(array_filter(array_map(fn ($b) => strtoupper(trim((string) $b)), $boxes))));

        if (empty($boxes)) {
            return redirect()->back()->with('error', 'Pilih minimal satu Box.');
        }

        if (!array_key_exists($area, $this->validAreas)) {
            return redirect()->back()->with('error', 'Area tidak valid.');
        }

        $member = DB::connection('rifa')
            ->table('employees')
            ->where('nik', $nik)
            ->first();

        if (!$member) {
            return redirect()->back()->with('error', 'NIK tidak ditemukan di data member.');
        }

        $added = [];
        foreach ($boxes as $box) {
            if (!preg_match('/^[A-Z]$/', $box)) {
                continue;
            }
            $exists = MemberPerakitan::where('nik', $nik)->where('area', $area)->where('box', $box)->exists();
            if (!$exists) {
                MemberPerakitan::create([
                    'nik'  => $nik,
                    'area' => $area,
                    'box'  => $box,
                ]);
                $added[] = $box;
            }
        }

        if (empty($added)) {
            return redirect()->back()->with('error', $member->nama . ' sudah terdaftar di area ' . ucwords(str_replace('_', ' ', $area)) . ' untuk semua box yang dipilih.');
        }

        return redirect()->back()->with('success', $member->nama . ' ditambahkan ke area ' . ucwords(str_replace('_', ' ', $area)) . ' box ' . implode(', ', $added) . '.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'area' => 'required|string',
            'box'  => 'required|string',
        ]);

        $memberPerakitan = MemberPerakitan::findOrFail($id);

        $area = trim($request->input('area'));
        $box = trim($request->input('box'));

        if (!array_key_exists($area, $this->validAreas)) {
            return response()->json(['message' => 'Area tidak valid.'], 422);
        }

        if (!in_array($box, $this->validAreas[$area])) {
            return response()->json(['message' => 'Box tidak valid untuk area tersebut.'], 422);
        }

        $exists = MemberPerakitan::where('nik', $memberPerakitan->nik)
            ->where('area', $area)
            ->where('box', $box)
            ->where('id', '!=', $memberPerakitan->id)
            ->exists();
        if ($exists) {
            return response()->json(['message' => 'Member sudah terdaftar di area & box tersebut.'], 422);
        }

        $memberPerakitan->update([
            'area' => $area,
            'box'  => $box,
        ]);

        return response()->json(['message' => 'Member perakitan berhasil diperbarui.']);
    }

    public function destroy(Request $request, $id)
    {
        $memberPerakitan = MemberPerakitan::findOrFail($id);
        if ($request->filled('nik') && $request->filled('area')) {
            MemberPerakitan::where('nik', $request->nik)->where('area', $request->area)->delete();
        } else {
            $memberPerakitan->delete();
        }
        return response()->json(['message' => 'Member perakitan deleted successfully.']);
    }
}
