<?php
// app/Models/DetailBoilingTank.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DetailBoilingTank extends Model
{
    protected $fillable = [
        'uuid',
        'report_uuid',
        'kode_produksi',
        'start',
        'end',
        'suhu_adonan',
        'aktual_suhu_tangki_1',
        'aktual_suhu_tangki_2',
        'sensori_bentuk',
        'sensori_warna',
        'sensori_aroma',
        'sensori_rasa',
        'sensori_tekstur',
        'source_type', 'source_uuid',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName()
    {
        return 'uuid';
    }

    public function report()
    {
        return $this->belongsTo(ReportBoilingTank::class, 'report_uuid', 'uuid');
    }

    public function checks()
    {
        return $this->hasMany(BoilingTankCheck::class, 'detail_uuid', 'uuid')
            ->orderBy('check_index');
    }

    public function source()
    {
        return $this->morphTo('source', 'source_type', 'source_uuid', 'uuid');
    }

    public function scopeUsingSource($query, string $type, array $uuids)
    {
        return $query->where('source_type', $type)
            ->whereIn('source_uuid', $uuids)
            ->whereHas('report', fn ($r) => $r->where('is_audit', false));
    }
}