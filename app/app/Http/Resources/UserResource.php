<?php

namespace App\Http\Resources;

use App\Http\Resources\Common\HumanDateResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
        'f_name' => $this->f_name,
        'l_name' => $this->l_name,
        'balance' => $this->balance,
        'mobile' => $this->mobile,
        'role' => $this->roles->first()?->name,
        'is_active' => (bool) $this->is_active,
        'joined_at' => HumanDateResource::make($this->created_at),
        ];
    }
}
