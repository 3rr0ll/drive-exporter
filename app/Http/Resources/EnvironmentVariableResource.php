<?php

namespace App\Http\Resources;

use App\Models\EnvironmentVariable;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EnvironmentVariable */
class EnvironmentVariableResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'value' => $this->is_secret ? null : $this->value,
            'type' => $this->is_secret ? 'secret' : 'config',
            'category' => $this->type,
            'environments' => $this->environments,
            'note' => $this->note,
            'is_required' => $this->is_required,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', fn (User $user): array => ['id' => $user->id, 'name' => $user->name]),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
