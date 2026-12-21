<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class DetailPackagingVerif extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    
    protected $table = 'detail_packaging_verifs';

    protected $fillable = [
        'uuid',
        'report_uuid',
        'product_uuid',
        'time',
        'production_code',
        'expired_date',
        'qc_verif',
        'kr_verif',
        'upload_md',
        'upload_qr',
        'upload_ed',
        'upload_md_multi',
        'gramase',
        'source_type', 'source_uuid',
    ];

    protected $auditEvents = [
        'updated',
    ];

    protected $casts = [
        'upload_md_multi' => 'array',
    ];

    public function report()
    {
        return $this->belongsTo(ReportPackagingVerif::class, 'report_uuid', 'uuid');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_uuid', 'uuid');
    }

    public function checklist()
    {
        return $this->hasOne(ChecklistPackagingDetail::class, 'detail_uuid', 'uuid');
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