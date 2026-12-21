<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class DetailMdProduct extends Model implements Auditable
{

    use \OwenIt\Auditing\Auditable;
    
    protected $table = 'detail_md_products';

    protected $fillable = [
        'uuid',
        'report_uuid',
        'product_uuid',
        'time',
        'production_code',
        'gramase',
        'best_before',
        'program_number',
        'corrective_action',
        'verification',
        'process_type',
        'status',
        'is_test_piece',
        'source_type', 'source_uuid',
    ];

    protected $auditEvents = [
        'updated',
    ];

    protected $casts = [
        'time' => 'datetime:H:i',
        'status' => 'boolean',
    ];

    public function report()
    {
        return $this->belongsTo(ReportMdProduct::class, 'report_uuid', 'uuid');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_uuid', 'uuid');
    }

    public function positions()
    {
        return $this->hasMany(PositionMdProduct::class, 'detail_uuid', 'uuid');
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