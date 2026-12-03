<?php

namespace App\Http\Resources;

use App\Http\Resources\Common\HumanDateResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'user_id'       => $this->user_id,
            'driver_id'     => $this->driver_id,
            'items'         => OrderItemResource::collection($this->whenLoaded('orderItems')),
            'user'          => UserResource::make($this->whenLoaded('user')),
            'delivery_cost' => $this->delivery_cost,
            'part_cost'     => $this->part_cost,
            'full_cost'     => $this->full_cost,
            'status'        => $this->status,
            'status_label'  => trans('order_status.' . $this->status),
            'cancel_reason' => $this->cancel_reason,
            'created_at'    => HumanDateResource::make($this->created_at)
        ];
    }
}
