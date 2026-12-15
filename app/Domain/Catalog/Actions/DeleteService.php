<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Shared\Exceptions\ResourceInUse;
use App\Models\Service;
use Illuminate\Support\Facades\DB;

class DeleteService
{
    /**
     * @throws ResourceInUse when appointments still point at the service.
     */
    public function handle(Service $service): void
    {
        if ($service->appointments()->exists()) {
            throw new ResourceInUse('This service has appointments, so it cannot be deleted.');
        }

        DB::transaction(function () use ($service) {
            $service->employees()->detach();
            $service->delete();
        });
    }
}
