<?php

namespace App\Console\Commands;

use App\Enums\SponsorPackage;
use App\Models\Sponsor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One-off migration from Airtable + S3. Safe to delete once sponsors live in the database.
 */
#[Signature('sponsors:import-airtable {--id= : Airtable base ID} {--key= : Airtable API key}')]
#[Description('Import sponsors (and their logos) from the old Airtable base')]
class ImportAirtableSponsors extends Command
{
    public function handle(): int
    {
        $id = $this->option('id') ?? config('services.airtable.id');
        $key = $this->option('key') ?? config('services.airtable.key');

        if (! $id || ! $key) {
            $this->error('Provide --id and --key, or set AIRTABLE_ID and AIRTABLE_API_KEY.');

            return self::FAILURE;
        }

        $records = Http::withToken($key)
            ->get("https://api.airtable.com/v0/{$id}/Sponsors")
            ->throw()
            ->json('records');

        foreach ($records as $index => $record) {
            $fields = $record['fields'];
            $name = $fields['Organisation Name'] ?? null;
            $package = SponsorPackage::tryFrom(Str::lower($fields['Package'] ?? ''));

            if (! $name || ! $package) {
                $this->warn("Skipping record {$record['id']}: missing name or unknown package.");

                continue;
            }

            Sponsor::updateOrCreate(['name' => $name], [
                'package' => $package,
                'description' => $fields['Description'] ?? null,
                'website' => $fields['Website'] ?? null,
                'logo' => $this->downloadLogo($fields['Logo'] ?? null, $name),
                'sort' => $index,
                'is_published' => ($fields['Status'] ?? null) === 'Complete',
            ]);

            $this->line("Imported {$name}");
        }

        return self::SUCCESS;
    }

    private function downloadLogo(?string $url, string $name): ?string
    {
        if (! $url) {
            return null;
        }

        $response = Http::get($url);

        if ($response->failed()) {
            $this->warn("Could not download logo for {$name}: {$url}");

            return null;
        }

        $extension = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'png';
        $path = 'sponsors/'.Str::slug($name).'.'.$extension;

        Storage::disk('public')->put($path, $response->body());

        return $path;
    }
}
