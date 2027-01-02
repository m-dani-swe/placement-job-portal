<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    public function record(?User $actor, string $action, Model $subject, array $properties = []): void
    {
        $log = new AuditLog([
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'properties' => $properties,
        ]);
        $log->actor_id = $actor?->id;
        $log->save();
    }
}
