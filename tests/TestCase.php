<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    protected function fakeSessionize(): void
    {
        Http::fake([
            'sessionize.com/api/v2/*/view/GridSmart' => Http::response($this->fixture('sessionize-grid.json')),
            'sessionize.com/api/v2/*/view/Speakers' => Http::response($this->fixture('sessionize-speakers.json')),
        ]);
    }

    protected function fixture(string $name): array
    {
        return json_decode(file_get_contents(__DIR__.'/Fixtures/'.$name), true);
    }

    /**
     * The rooms of the first time slot that runs talks in parallel.
     */
    protected function parallelRooms(): array
    {
        return collect($this->fixture('sessionize-grid.json'))
            ->flatMap(fn (array $day) => $day['timeSlots'])
            ->first(fn (array $slot) => count($slot['rooms']) > 1)['rooms'];
    }
}
