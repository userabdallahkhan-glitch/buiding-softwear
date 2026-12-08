<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            static::recordAudit('created', $model, $model->getAttributes());
        });

        static::updated(function ($model) {
            $dirty = $model->getDirty();
            unset($dirty['updated_at']);

            if ($dirty === []) {
                return;
            }

            $changes = [];
            foreach ($dirty as $key => $newValue) {
                $changes[$key] = [
                    'old' => $model->getOriginal($key),
                    'new' => $newValue,
                ];
            }

            static::recordAudit('updated', $model, $changes);
        });

        static::deleted(function ($model) {
            static::recordAudit('deleted', $model, null);
        });
    }

    protected static function recordAudit(string $action, $model, ?array $changes): void
    {
        try {
            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'action' => $action,
                'model' => class_basename($model),
                'model_id' => $model->getKey(),
                'changes' => $changes,
                'ip_address' => request()?->ip(),
            ]);
        } catch (\Throwable) {
            // Avoid breaking core transactions if audit table is not yet migrated in early setup
        }
    }
}
