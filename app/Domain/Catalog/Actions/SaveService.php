<?php

namespace App\Domain\Catalog\Actions;

use App\Models\Service;
use Illuminate\Support\Str;

/**
 * Creates or updates a bookable service. Prices are stored in cents.
 */
class SaveService
{
    /**
     * @param  array{title?: string, duration?: int, price?: int}  $attributes
     */
    public function handle(Service $service, array $attributes): Service
    {
        if (isset($attributes['title'])) {
            $attributes['slug'] = Str::slug($attributes['title']);
        }

        $service->fill($attributes)->save();

        return $service;
    }
}
