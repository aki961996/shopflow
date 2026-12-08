<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => number_format($this->price / 100, 2, '.', ''),
            'in_stock' => $this->stock > 0, // exact stock count പുറത്ത് കാണിക്കുന്നില്ല
        ];
    }
}
