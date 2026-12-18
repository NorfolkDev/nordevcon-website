<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            'home' => ['/'],
            'about' => ['/about'],
            'attend' => ['/attend'],
            'conference' => ['/conference'],
            'volunteer' => ['/volunteer'],
            'sponsor' => ['/sponsor'],
            'speak' => ['/speak'],
            'schedule' => ['/schedule'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_renders(string $uri): void
    {
        $this->fakeSessionize();

        $this->get($uri)
            ->assertOk()
            ->assertSee(config('variables.title'));
    }

    public function test_the_home_page_shows_the_schedule(): void
    {
        $this->fakeSessionize();
        $session = $this->parallelRooms()[0]['session'];

        $this->get('/')->assertOk()->assertSee($session['title']);
    }

    public function test_the_personal_schedule_only_shows_the_chosen_sessions(): void
    {
        $this->fakeSessionize();
        $rooms = $this->parallelRooms();
        [$chosen, $other] = [$rooms[0]['session'], $rooms[1]['session']];

        $this->get('/schedule?s='.$chosen['id'])
            ->assertOk()
            ->assertSee($chosen['title'])
            ->assertDontSee($other['title']);
    }

    public function test_the_admin_panel_requires_a_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_urls_use_https_when_the_proxy_says_so(): void
    {
        Route::get('/__url', fn () => url('/'));

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.5'])
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get('/__url')
            ->assertContent('https://localhost');
    }
}
