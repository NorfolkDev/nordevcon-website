<?php

namespace App\Models;

use App\Enums\SponsorPackage;
use Database\Factories\SponsorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'package', 'description', 'logo', 'website', 'sort', 'is_published'])]
class Sponsor extends Model
{
    /** @use HasFactory<SponsorFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'package' => SponsorPackage::class,
            'is_published' => 'boolean',
        ];
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort')->orderBy('name');
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->logo ? Storage::disk('public')->url($this->logo) : null);
    }

    /**
     * The sponsor's website, tagged with our UTM parameters.
     */
    protected function link(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->website) {
                return null;
            }

            $separator = str_contains($this->website, '?') ? '&' : '?';

            return $this->website.$separator.http_build_query([
                'utm_source' => 'nordevcon',
                'utm_medium' => 'website',
                'utm_campaign' => config('variables.utm_campaign'),
            ]);
        });
    }
}
