<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'duration_minutes' => $this->duration,
            'price_cents' => $this->price,
            'price_formatted' => number_format($this->price / 100, 2),
            'employees' => EmployeeResource::collection($this->whenLoaded('employees')),
        ];
    }
}
