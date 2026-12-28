<?php

namespace App\Models\Concerns;

use App\Models\Scopes\AuditModeScope;

trait AuditAware
{
    protected static function bootAuditAware(): void
    {
        static::addGlobalScope(new AuditModeScope);
    }
}