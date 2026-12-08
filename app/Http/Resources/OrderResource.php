<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Concept 7: API Resource. DB structure-ഉം API contract-ഉം വേർതിരിക്കുന്നു.
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'total' => number_format($this->total / 100, 2, '.', ''),   // cents -> "49.99"
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'transaction_id' => $this->when((bool) $request->user()?->is_admin, $this->transaction_id),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
