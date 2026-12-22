<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class AuditModeScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $isAudit = $model->qualifyColumn('is_audit');

        if (! session('is_auditor')) {
            $builder->where($isAudit, false);
            return;
        }

        // audit rows + operational rows that don't have an audit copy yet
        $audited = $model->newQueryWithoutScopes()
            ->where('is_audit', true)
            ->whereNotNull('source_uuid')
            ->select('source_uuid');

        $builder->where(fn ($q) => $q
            ->where($isAudit, true)
            ->orWhere(fn ($s) => $s
                ->where($isAudit, false)
                ->whereNotIn($model->qualifyColumn('uuid'), $audited)));
    }
}