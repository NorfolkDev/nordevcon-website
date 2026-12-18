<?php

namespace App\Services;

use App\Data\Sessions\Schedule;
use App\Data\Sessions\Speakers;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class Sessionize
{
    /**
     * Data is served from cache while fresh, served stale (and refreshed after the
     * response is sent) until the stale limit, then fetched synchronously. A failed
     * refresh throws inside the deferred callback, so the stale copy survives.
     */
    private const FRESH_SECONDS = 15 * 60;

    private const STALE_SECONDS = 7 * 24 * 60 * 60;

    public function schedule(): Schedule
    {
        return Schedule::fromSessionize($this->fetch('GridSmart'), $this->speakers());
    }

    public function speakers(): Speakers
    {
        return Speakers::fromSessionize($this->fetch('Speakers'));
    }

    private function fetch(string $view): array
    {
        $id = config('variables.sessionize_id');
        $request = fn () => Http::timeout(10)
            ->get("https://sessionize.com/api/v2/{$id}/view/{$view}")
            ->throw()
            ->json();

        if (app()->isLocal()) {
            return $request();
        }

        return Cache::flexible(
            "sessionize:{$id}:{$view}",
            [self::FRESH_SECONDS, self::STALE_SECONDS],
            $request,
        );
    }
}
