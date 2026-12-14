<?php

namespace App\Http\Controllers\Perakitan;

use App\Http\Controllers\Controller;
use App\Models\MemberPerakitan;
use App\Models\PartKurang;
use App\Models\Record;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CommentController extends Controller
{
    public function index()
    {
        return view('perakitan.comment.index');
    }

    public function myList(Request $request)
    {
        $user = Auth::guard('perakitan')->user();
        if (!$user) {
            return response()->json(['records' => []]);
        }

        $query = PartKurang::with(['member', 'record'])
            ->where('perakitan_nik', $user->nik);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function($q) use ($term) {
                $q->where('sequence_no', 'like', "%{$term}%")
                  ->orWhere('type', 'like', "%{$term}%")
                  ->orWhere('area', 'like', "%{$term}%")
                  ->orWhere('comment', 'like', "%{$term}%");
            });
        }

        $photoBase = '/iseki_rifa/public/photo_employee';

        $perPage = 5;
        $page = max(1, (int) $request->input('page', 1));
        $total = $query->count();
        $items = $query->orderBy('comment_time', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $records = $items->map(function ($pk) use ($photoBase) {
            $memberPhoto = null;
            if ($pk->member && $pk->member->photo_employee) {
                $memberPhoto = $photoBase . '/' . $pk->member->photo_employee;
            }

            return [
                'Id_Part_Kurang'         => $pk->id,
                'Id_Record'              => $pk->id_record,
                'Sequence_No'            => $pk->sequence_no,
                'Production_Date'        => $pk->production_date,
                'Type'                   => $pk->type,
                'Area'                   => $pk->area,
                'Area_Label'             => ucwords(str_replace('_', ' ', $pk->area)),
                'Member_Name'            => $pk->member->nama ?? 'Unknown',
                'Member_Nik'             => $pk->member_nik ?? ($pk->member->nik ?? '-'),
                'Member_Photo'           => $memberPhoto,
                'Time_Record'            => ($pk->record && $pk->record->Time_Record) ? \Carbon\Carbon::parse($pk->record->Time_Record)->format('d/m/Y H:i') : '-',
                'Perakitan_Comment'      => $pk->comment,
                'Category'               => $pk->category ?? 'kurang',
                'Perakitan_Nik'          => $pk->perakitan_nik,
                'Perakitan_Comment_Time' => $pk->comment_time ? $pk->comment_time->format('d/m/Y H:i') : null,
                'Status'                 => $pk->status ?? 'pending',
            ];
        });

        $hasMore = ($page * $perPage) < $total;

        return response()->json([
            'records'      => $records,
            'total'        => $total,
            'page'         => $page,
            'per_page'     => $perPage,
            'has_more'     => $hasMore,
        ]);
    }

    public function markReceived(Request $request, $id)
    {
        $partKurang = PartKurang::where('id', $id)
            ->where('status', 'pending')
            ->firstOrFail();

        $partKurang->update([
            'status'        => 'oke',
            'received_time' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Catatan part kurang telah ditandai sebagai diterima.',
        ]);
    }

    public function search(Request $request)
    {
        $sequenceNo = $request->query('sequence_no');
        $productionDate = $request->query('production_date');

        if (!$sequenceNo || !$productionDate) {
            return response()->json([
                'found'   => false,
                'message' => 'Parameter sequence_no dan production_date wajib diisi.',
                'records' => [],
            ]);
        }

        $perakitan = Auth::guard('perakitan')->user();
        $registrations = $perakitan
            ? MemberPerakitan::where('nik', $perakitan->nik)->get()
            : collect();

        $allowedAreas = $registrations->pluck('area')->filter()->unique()->values()->all();
        $allowedBoxes = $registrations->pluck('box')
            ->flatMap(fn ($b) => array_map('trim', explode(',', (string) $b)))
            ->filter()
            ->map(fn ($b) => strtoupper($b))
            ->unique()
            ->values()
            ->all();

        $query = Record::with(['member', 'partKurangs', 'recordLists'])
            ->where('Sequence_No_Record', $sequenceNo)
            ->where('Production_Date_Record', $productionDate);

        if (!empty($allowedAreas)) {
            $query->whereIn('Area', $allowedAreas);
        }

        $records = $query->get();

        if ($records->isEmpty()) {
            return response()->json([
                'found'   => false,
                'message' => 'Data tidak ditemukan untuk area Anda pada Sequence ' . $sequenceNo . ' & Prod. Date ' . $productionDate,
                'records' => [],
            ]);
        }

        // Ambil foto part dari iseki_recorder berdasarkan Code_Rack
        $allRackCodes = $records->flatMap(fn ($r) => $r->recordLists->pluck('Code_Rack'))
            ->filter()
            ->unique()
            ->values();

        $recorderPhotos = $allRackCodes->isEmpty()
            ? collect()
            : DB::connection('recorder')
                ->table('part_photos')
                ->whereIn('name', $allRackCodes)
                ->pluck('photo_path', 'name');

        $recorderBaseUrl = $request->getSchemeAndHttpHost() . '/iseki_recorder/public/';
        $photoBase = '/iseki_rifa/public/photo_employee';

        $data = $records->map(function ($r) use ($photoBase, $allowedBoxes, $recorderPhotos, $recorderBaseUrl) {
            $memberPhoto = null;
            if ($r->member && $r->member->photo_employee) {
                $memberPhoto = $photoBase . '/' . $r->member->photo_employee;
            }

            $pk = PartKurang::where('id_record', $r->Id_Record)->latest('id')->first();

            $parts = $r->recordLists
                ->filter(function ($rl) use ($allowedBoxes) {
                    if (empty($allowedBoxes)) {
                        return true;
                    }
                    return in_array(strtoupper(trim((string) $rl->Box)), $allowedBoxes, true);
                })
                ->sortBy('Sequence_No')
                ->values()
                ->map(function ($rl) use ($recorderPhotos, $recorderBaseUrl) {
                    $path = $recorderPhotos->get($rl->Code_Rack);
                    $photoUrl = null;
                    if ($path) {
                        $cleanPath = ltrim($path, '/');
                        if (!str_starts_with($cleanPath, 'uploads/')) {
                            $cleanPath = 'uploads/part-photos/' . $cleanPath;
                        }
                        $photoUrl = $recorderBaseUrl . $cleanPath;
                    }

                    return [
                        'Id_Record_List' => $rl->Id_Record_List,
                        'Sequence_No'    => $rl->Sequence_No,
                        'Code_Part'      => $rl->Code_Part,
                        'Name_Part'      => $rl->Name_Part,
                        'Code_Rack'      => $rl->Code_Rack,
                        'Location_Rack'  => $rl->Location_Rack,
                        'Box'            => $rl->Box,
                        'Qty'            => $rl->Qty,
                        'photo_url'      => $photoUrl,
                    ];
                });

            return [
                'Id_Record'              => $r->Id_Record,
                'Sequence_No'            => $r->Sequence_No_Record,
                'Production_Date'        => $r->Production_Date_Record,
                'Type'                   => $r->Type,
                'Area'                   => $r->Area,
                'Area_Label'             => ucwords(str_replace('_', ' ', $r->Area)),
                'Member_Name'            => $r->member ? $r->member->nama : 'Unknown',
                'Member_Nik'             => $r->member ? $r->member->nik : '-',
                'Member_Photo'           => $memberPhoto,
                'Time_Record'            => $r->Time_Record ? \Carbon\Carbon::parse($r->Time_Record)->format('d/m/Y H:i') : '-',
                'Id_Part_Kurang'         => $pk ? $pk->id : null,
                'Perakitan_Comment'      => $pk ? $pk->comment : null,
                'Category'               => $pk ? $pk->category : null,
                'Perakitan_Comment_Time' => $pk && $pk->comment_time ? $pk->comment_time->format('d/m/Y H:i') : null,
                'Perakitan_Comment_Status' => $pk ? $pk->status : null,
                'parts'                  => $parts,
            ];
        });

        return response()->json([
            'found'   => true,
            'records' => $data,
        ]);
    }

    public function store(Request $request, $id)
    {
        $request->validate([
            'comment'  => 'required|string|max:1000',
            'category' => 'required|in:kosong,kurang,salah,ng',
        ]);

        $record = Record::with('member')->findOrFail($id);
        $user = Auth::guard('perakitan')->user();
        $comment = trim($request->input('comment'));
        $category = trim($request->input('category'));

        // Simpan sebagai catatan part kurang baru di tabel part_kurangs (setiap submit menambah row baru)
        $partKurang = PartKurang::create([
            'id_record'       => $record->Id_Record,
            'sequence_no'     => $record->Sequence_No_Record,
            'production_date' => $record->Production_Date_Record,
            'type'            => $record->Type,
            'area'            => $record->Area,
            'id_user'         => $record->Id_User,
            'member_nik'      => $record->member->nik ?? null,
            'perakitan_nik'   => $user ? $user->nik : null,
            'comment'         => $comment,
            'category'        => $category,
            'comment_time'    => now(),
            'status'          => 'pending',
            'received_time'   => null,
        ]);

        return response()->json([
            'success'                => true,
            'message'                => 'Catatan part kurang berhasil disimpan ke tabel part_kurangs.',
            'Id_Part_Kurang'         => $partKurang->id,
            'Perakitan_Comment'      => $comment,
            'Category'               => $category,
            'Perakitan_Nik'          => $user ? $user->nik : null,
            'Perakitan_Name'         => $user ? $user->nama : null,
            'Perakitan_Comment_Time' => now()->format('d/m/Y H:i'),
            'Status'                 => 'pending',
        ]);
    }
}

