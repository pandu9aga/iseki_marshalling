<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NgRackLog extends Model
{
    protected $table = 'ng_rack_logs';

    protected $fillable = [
        'id_record',
        'id_record_list',
        'id_user',
        'expected_code_rack',
        'scanned_code_rack',
    ];

    public function record()
    {
        return $this->belongsTo(Record::class, 'id_record', 'Id_Record');
    }

    public function recordList()
    {
        return $this->belongsTo(Record_List::class, 'id_record_list', 'Id_Record_List');
    }

    public function member()
    {
        return $this->belongsTo(Member::class, 'id_user', 'id');
    }
}
