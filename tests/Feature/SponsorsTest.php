<?php

namespace Tests\Feature;

use App\Enums\SponsorPackage;
use App\Filament\Resources\Sponsors\Pages\CreateSponsor;
use App\Filament\Resources\Sponsors\Pages\ListSponsors;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RyanChandler\LaravelCloudflareTurnstile\Facades\Turnstile;
use Tests\TestCase;

class SponsorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_sponsors_are_shown(): void
    {
        $this->fakeSessionize();
        $published = Sponsor::factory()->create(['package' => SponsorPackage::Partner]);
        $draft = Sponsor::factory()->unpublished()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee($published->name)
            ->assertSee('utm_campaign='.config('variables.utm_campaign'), escape: false)
            ->assertDontSee($draft->name);
    }

    public function test_organisers_can_list_sponsors_in_the_admin_panel(): void
    {
        $sponsors = Sponsor::factory()->count(3)->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ListSponsors::class)
            ->assertOk()
            ->assertCanSeeTableRecords($sponsors);
    }

    public function test_organisers_can_create_a_sponsor_with_a_logo(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateSponsor::class)
            ->fillForm([
                'name' => 'Crab Industries',
                'package' => SponsorPackage::Elite->value,
                'website' => 'https://example.com',
                'is_published' => true,
                'logo' => UploadedFile::fake()->image('crab.png'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $sponsor = Sponsor::sole();
        $this->assertSame(SponsorPackage::Elite, $sponsor->package);
        Storage::disk('public')->assertExists($sponsor->logo);
    }

    public function test_the_sponsor_enquiry_is_sent_to_hubspot(): void
    {
        Turnstile::fake();
        Http::fake(['api.hsforms.com/*' => Http::response()]);

        $this->from('/sponsor')
            ->post('/sponsor', [
                'cf-turnstile-response' => Turnstile::dummy(),
                'firstname' => 'Ada',
                'lastname' => 'Lovelace',
                'phone' => '01603 000000',
                'email' => 'ada@example.com',
            ])
            ->assertRedirect('/sponsor')
            ->assertSessionHas('success');

        Http::assertSent(fn ($request) => str_contains($request->body(), 'ada@example.com'));
    }

    public function test_a_hubspot_failure_is_shown_to_the_user(): void
    {
        Turnstile::fake();
        Http::fake(['api.hsforms.com/*' => Http::response(status: 500)]);

        $this->from('/sponsor')
            ->post('/sponsor', [
                'cf-turnstile-response' => Turnstile::dummy(),
                'firstname' => 'Ada',
                'lastname' => 'Lovelace',
                'phone' => '01603 000000',
                'email' => 'ada@example.com',
            ])
            ->assertRedirect('/sponsor')
            ->assertSessionHasErrors('hubspot');
    }
}
