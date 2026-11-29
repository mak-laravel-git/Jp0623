<?php

namespace App\Http\Controllers\Frontend;

use App\Demo\HomePageData;
use App\Http\Controllers\Controller;
use App\Services\LeadService;
use App\Services\SeoMetaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The page an SMS lead link opens. Phones build the link preview from its meta tags.
 */
class LeadListingController extends Controller
{
    public function __construct(
        private LeadService $leads,
        private SeoMetaService $seo,
    ) {}

    public function show(Request $request, string $listing): Response
    {
        $lead = $this->leads->publicListing($listing);

        $heading = $lead === null ? 'This lead is no longer available' : $this->heading($lead);
        $description = $lead === null
            ? 'Log in to see the vending and office coffee leads that are available now.'
            : $this->description($lead);

        return Inertia::render('frontend/lead-listing', [
            'site' => HomePageData::site(),
            'lead' => $lead,
            'heading' => $heading,
            'isSignedIn' => $request->user() !== null,
            'seo' => [
                'title' => $heading.' | '.config('seo.site_name'),
                'description' => $description,
                'canonical' => $this->seo->absoluteUrl('/'.$request->path()),
                'schema' => null,
            ],
        ]);
    }

    /**
     * For example "Vending Location for Sale in Houston, TX".
     *
     * @param  array{id: string, city: string, st: string}  $lead
     */
    private function heading(array $lead): string
    {
        $kind = str_starts_with($lead['id'], 'C-') ? 'Office Coffee' : 'Vending';
        $place = implode(', ', array_filter([$lead['city'], $lead['st']]));

        return $kind.' Location for Sale'.($place === '' ? '' : ' in '.$place);
    }

    /**
     * @param  array{type: string, people: int|null, wants: string}  $lead
     */
    private function description(array $lead): string
    {
        return implode(' · ', array_filter([
            $lead['type'],
            $lead['people'] === null ? null : $lead['people'].' employees on site',
            $lead['wants'] === '' ? null : 'Wants: '.$lead['wants'],
        ]));
    }
}
