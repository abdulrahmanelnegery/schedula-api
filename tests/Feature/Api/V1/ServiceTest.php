<?php

use App\Models\Service;

test('anyone can list services', function () {
    Service::factory()->count(3)->create();

    $this->getJson('/api/v1/services')
        ->assertOk()
        ->assertJsonCount(3);
});

test('anyone can view a single service', function () {
    $service = Service::factory()->create();

    $this->getJson("/api/v1/services/{$service->id}")
        ->assertOk()
        ->assertJsonFragment(['id' => $service->id]);
});
