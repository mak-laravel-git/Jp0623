<?php

use App\Models\CoffeeServiceRequest;
use App\Models\LeadPurchase;
use App\Models\User;
use App\Models\VendingRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function listedVendingLead(array $attributes = []): VendingRequest
{
    return VendingRequest::factory()->create([
        'business_name' => 'Riverside Logistics',
        'contact_name' => 'Jane Contactperson',
        'email' => 'jane@riverside.test',
        'phone' => '(713) 555-0142',
        'address' => '4821 Hidden Street',
        'address_or_zip' => '4821 Hidden Street, Houston, TX 77002',
        'city' => 'Houston',
        'state' => 'TX',
        'postal_code' => '77002',
        'employees_on_site' => 60,
        'machine_interests' => ['Snack', 'Drinks'],
        'price' => 175,
        'status' => VendingRequest::STATUS_NEW,
        ...$attributes,
    ]);
}

test('anyone with the link sees the lead with a link preview title', function () {
    $lead = listedVendingLead();

    $this->get(route('lead-listings.show', 'V-'.$lead->id))
        ->assertOk()
        ->assertSee('<meta property="og:title" content="Vending Location for Sale in Houston, TX | '.e(config('seo.site_name')).'">', false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('frontend/lead-listing')
            ->where('heading', 'Vending Location for Sale in Houston, TX')
            ->where('lead.id', 'V-'.$lead->id)
            ->where('lead.city', 'Houston')
            ->where('lead.people', 60)
            ->where('lead.wants', 'Snack, Drinks')
            ->missing('lead.price')
            ->missing('lead.zip')
        );
});

test('the shared lead page never contains the business or contact details', function () {
    $lead = listedVendingLead();

    $this->get(route('lead-listings.show', 'V-'.$lead->id))
        ->assertOk()
        ->assertDontSee('Riverside Logistics')
        ->assertDontSee('Jane Contactperson')
        ->assertDontSee('jane@riverside.test')
        ->assertDontSee('555-0142')
        ->assertDontSee('4821 Hidden Street')
        ->assertDontSee('77002');
});

test('a coffee lead has its own heading', function () {
    $lead = CoffeeServiceRequest::factory()->create(['city' => 'Austin', 'state' => 'TX']);

    $this->get(route('lead-listings.show', 'C-'.$lead->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('heading', 'Office Coffee Location for Sale in Austin, TX')
            ->where('lead.id', 'C-'.$lead->id)
        );
});

test('unpriced and closed leads show no details', function (array $attributes) {
    $lead = listedVendingLead($attributes);

    $this->get(route('lead-listings.show', 'V-'.$lead->id))
        ->assertOk()
        ->assertDontSee('Houston')
        ->assertInertia(fn (Assert $page) => $page
            ->where('lead', null)
            ->where('heading', 'This lead is no longer available')
        );
})->with([
    'not priced yet' => [['price' => null]],
    'closed' => [['status' => 'closed']],
]);

test('a lead that someone is buying or has bought shows no details', function (bool $isPaid) {
    $lead = listedVendingLead();
    $factory = LeadPurchase::factory()->for(User::factory());

    ($isPaid ? $factory : $factory->pending())->create(['leadable_id' => $lead->id]);

    $this->get(route('lead-listings.show', 'V-'.$lead->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('lead', null));
})->with(['paid' => true, 'pending' => false]);

test('a lead that does not exist looks the same as an unavailable one', function () {
    $this->get(route('lead-listings.show', 'V-999'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('lead', null));
});

test('a malformed lead link is not found', function () {
    $this->get('/l/12')->assertNotFound();
});
