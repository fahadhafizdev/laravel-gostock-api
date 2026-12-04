<?php

namespace App\Http\Resources;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AuditLog */
class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'actor_role' => $this->actor_role,
            'actor' => $this->whenLoaded('actor', fn () => $this->actor ? new UserResource($this->actor) : null),
            'metadata_before' => $this->metadata_before,
            'metadata_after' => $this->metadata_after,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
