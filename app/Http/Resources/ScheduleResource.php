<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        $formatted = [];
        foreach ($days as $day) {
            $start = $this->{"{$day}_starts_at"};
            $end = $this->{"{$day}_ends_at"};
            $formatted[$day] = $start && $end
                ? ['starts_at' => $start, 'ends_at' => $end]
                : null;
        }

        return [
            'id' => $this->id,
            'period_starts' => $this->starts_at?->toDateString(),
            'period_ends' => $this->ends_at?->toDateString(),
            'days' => $formatted,
        ];
    }
}
