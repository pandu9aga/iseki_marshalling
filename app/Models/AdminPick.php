<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminPick extends Model
{
    protected $table = 'admin_picks';

    protected $fillable = [
        'area',
        'sequence_no',
        'production_date',
        'type_tractor',
        'qr_raw',
        'id_admin',
        'picked_at',
        'sync_message',
    ];
}
