<?php

namespace App\Observers;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class GlobalObserver
{
    public function created(Model $model)
    {
        $this->log($model, 'create');
    }

    public function updated(Model $model)
    {
        // Ignore updated_at/created_at changes only
        if ($model->wasChanged()) {
            $this->log($model, 'update');
        }
    }

    public function deleted(Model $model)
    {
        $this->log($model, 'delete');

        // Rule 12.10: If a user deletes their account, reject their sponsorship
        if ($model instanceof \App\Models\User) {
            // Check if they are a filleul with a pending sponsorship
            $sponsorship = $model->sponsorship;
            if ($sponsorship && $sponsorship->statut !== 'rejected') {
                $sponsorship->update([
                    'statut' => 'rejected'
                ]);
            }
        }
    }

    /*
     * Restored event for soft deletes
     */
    public function restored(Model $model)
    {
        $this->log($model, 'restore');
    }

    private function log(Model $model, string $action)
    {
        if (!Auth::check()) {
            // System action or unauthenticated (e.g. registration)
            // We can still log it if needed, or skip. For now, log if we have a user or if it's crucial.
            if ($action === 'create' && $model instanceof \App\Models\User) {
                // Special case: Registration
            } else {
                return; // Skip logging if not auth
            }
        }

        $userId = Auth::id() ?? ($model instanceof \App\Models\User ? $model->id : null);

        ActivityLog::create([
            'user_id' => $userId,
            'action' => $action,
            'subject_type' => get_class($model),
            'subject_id' => $model->id,
            'description' => $this->getDescription($model, $action),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    private function getDescription(Model $model, string $action)
    {
        $details = ucfirst($action) . ' ' . class_basename($model);
        if ($action === 'update') {
            $changes = $model->getChanges();
            unset($changes['updated_at']);
            if (!empty($changes)) {
                $details .= ' (Fields: ' . implode(', ', array_keys($changes)) . ')';
            }
        }
        return $details;
    }
}
