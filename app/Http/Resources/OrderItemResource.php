<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'product' => new ProductResource($this->whenLoaded('product')),
            'qty' => $this->qty,
            'unit_price' => number_format($this->price / 100, 2, '.', ''),
            'line_total' => number_format($this->price * $this->qty / 100, 2, '.', ''),
        ];
    }
}
