<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable;

class DetailFreezPackaging extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'detail_freez_packagings';

    protected $fillable = [
        'uuid',
        'report_uuid',
        'product_uuid',
        'start_time',
        'end_time',
        'production_code',
        'best_before',
        'corrective_action',
        'verif_after',
        'gramase',
        'release_status',
        'notes',
        'source_type', 'source_uuid',
    ];

    protected $auditEvents = [
        'updated',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) $model->uuid = (string) Str::uuid();
        });
    }

    public function report()
    {
        return $this->belongsTo(ReportFreezPackaging::class, 'report_uuid', 'uuid');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_uuid', 'uuid');
    }

    public function freezing()
    {
        return $this->hasOne(DataFreezing::class, 'detail_uuid', 'uuid');
    }

    public function kartoning()
    {
        return $this->hasOne(DataCartoning::class, 'detail_uuid', 'uuid');
    }

    public function documentations()
    {
        return $this->hasMany(
            FreezingDocumentation::class,
            'detail_uuid',
            'uuid'
        );
    }

    public function kartoningDocumentations()
    {
        return $this->hasMany(
            KartoningDocumentation::class,
            'detail_uuid',
            'uuid'
        );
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