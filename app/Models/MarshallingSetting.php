<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarshallingSetting extends Model
{
    protected $fillable = ['key', 'value'];

    // Urutan scan default (box|sequence) untuk record baru
    public static function scanOrder(): string
    {
        return static::where('key', 'scan_order')->value('value') ?: 'box';
    }

    // Pengecualian per No. Sequence produksi menang atas default global
    public static function scanOrderFor(?string $sequenceNo): string
    {
        $override = $sequenceNo === null ? null
            : ScanOrderOverride::where('sequence_no', trim($sequenceNo))->value('mode');

        return $override ?: static::scanOrder();
    }

    // Urutan prioritas abjad box (A-Z) untuk mode per box
    public static function boxPriorityOrder(): array
    {
        $default = range('A', 'Z');
        $raw = static::where('key', 'box_priority_order')->value('value');
        if (!$raw) {
            return $default;
        }

        $parsed = array_values(array_unique(array_filter(
            array_map(fn ($c) => strtoupper(trim($c)), explode(',', $raw)),
            fn ($c) => preg_match('/^[A-Z]$/', $c)
        )));

        foreach ($default as $letter) {
            if (!in_array($letter, $parsed, true)) {
                $parsed[] = $letter;
            }
        }

        return $parsed;
    }
}
