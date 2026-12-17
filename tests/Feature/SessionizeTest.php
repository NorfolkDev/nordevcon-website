<?php

namespace Tests\Feature;

use App\Services\Sessionize;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SessionizeTest extends TestCase
{
    public function test_it_builds_the_schedule_from_sessionize(): void
    {
        $this->fakeSessionize();

        $schedule = app(Sessionize::class)->schedule();
        $session = $schedule->days->flatMap->timeSlots->flatMap->sessions
            ->first(fn ($session) => $session->speakers->isNotEmpty());

        $this->assertCount(2, $schedule->days);
        $this->assertGreaterThan(0, $session->duration);
        $this->assertNotNull($session->speakers->first()?->fullName);
    }

    public function test_fresh_responses_are_served_from_the_cache(): void
    {
        $this->fakeSessionize();

        app(Sessionize::class)->speakers();
        app(Sessionize::class)->speakers();

        Http::assertSentCount(1);
    }

    public function test_stale_data_is_served_while_sessionize_is_down(): void
    {
        $this->fakeSessionize();
        $expected = app(Sessionize::class)->speakers()->list->count();

        // Past the fresh window, inside the stale window, with Sessionize failing.
        $this->travel(1)->hour();
        Http::fake(['*' => Http::response(status: 500)]);

        $this->assertSame($expected, app(Sessionize::class)->speakers()->list->count());
    }
}
