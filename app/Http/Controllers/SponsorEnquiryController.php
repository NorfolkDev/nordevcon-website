<?php

namespace App\Http\Controllers;

use App\Http\Requests\SponsorRequest;
use App\Services\Hubspot;
use Illuminate\Http\RedirectResponse;

class SponsorEnquiryController extends Controller
{
    public function __invoke(SponsorRequest $request): RedirectResponse
    {
        $response = Hubspot::submitForm(
            $request->validated('firstname'),
            $request->validated('lastname'),
            $request->validated('phone'),
            $request->validated('email'),
        );

        if (! $response->ok()) {
            return back()
                ->withInput()
                ->withErrors(['hubspot' => 'Unable to submit form, please contact us at conference@norfolkdevelopers.com']);
        }

        return back()->with('success', "We have received your request, check your inbox for a receipt and we'll be in touch shortly");
    }
}
