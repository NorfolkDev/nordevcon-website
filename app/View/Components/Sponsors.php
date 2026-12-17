<?php

namespace App\View\Components;

use App\Enums\SponsorPackage;
use App\Models\Sponsor;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Sponsors extends Component
{
    public function render(): View
    {
        $sponsors = Sponsor::published()->get()->groupBy(fn (Sponsor $sponsor) => $sponsor->package->value);

        return view('components.sponsors', [
            'elite' => $sponsors->get(SponsorPackage::Elite->value, collect()),
            'partners' => $sponsors->get(SponsorPackage::Partner->value, collect()),
            'associates' => $sponsors->get(SponsorPackage::Associate->value, collect()),
        ]);
    }
}
