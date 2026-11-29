<?php

use App\Enums\RoleEnum;
use App\Models\CoffeeServiceRequest;
use App\Models\LeadPurchase;
use App\Models\LocationType;
use App\Models\User;
use App\Models\VendingRequest;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    LocationType::factory()->create(['name' => 'Business / office', 'is_active' => true]);
    LocationType::factory()->create(['name' => 'Gym', 'is_active' => true]);
    Mail::fake();
    Queue::fake();

    $this->admin = User::factory()->create();
    $this->admin->assignRole(RoleEnum::SUPER_ADMIN->value);
});

function editableVendingLead(array $attributes = []): VendingRequest
{
    return VendingRequest::factory()->create($attributes + [
        'location_type' => 'Business / office',
        'business_name' => 'Old Business',
        'contact_name' => 'Old Contact',
        'email' => 'old@example.com',
        'phone' => '(713) 555-0000',
        'price' => 150,
    ]);
}

/**
 * What the edit form submits for a lead when nothing was typed, with the given changes.
 *
 * @return array<string, mixed>
 */
function vendingEditPayload(VendingRequest $lead, array $changes = []): array
{
    $saved = $lead->only([
        'location_type', 'location_type_note', 'business_name', 'address_or_zip', 'address', 'city', 'state',
        'postal_code', 'employees_on_site', 'daily_visitors', 'placement', 'space_notes', 'food_on_site',
        'comparing_quotes', 'machine_interests', 'machine_count', 'existing_vending', 'switch_reason',
        'contact_name', 'job_title', 'email', 'phone',
    ]);

    return $changes + $saved + [
        'latitude' => $lead->latitude === null ? null : (float) $lead->latitude,
        'longitude' => $lead->longitude === null ? null : (float) $lead->longitude,
    ];
}

/**
 * @return array<string, mixed>
 */
function coffeeEditPayload(CoffeeServiceRequest $lead, array $changes = []): array
{
    return $changes + $lead->only(['business_name', 'zip_code', 'address', 'city', 'state', 'postal_code', 'contact_name', 'phone', 'email', 'notes']) + [
        'latitude' => $lead->latitude === null ? null : (float) $lead->latitude,
        'longitude' => $lead->longitude === null ? null : (float) $lead->longitude,
    ];
}

test('only an admin can open or save the edit pages', function (string $source) {
    $lead = $source === 'vending' ? editableVendingLead() : CoffeeServiceRequest::factory()->create();
    $prefix = $source === 'vending' ? 'admin.vending-requests' : 'admin.coffee-service-requests';

    $this->get(route("{$prefix}.edit", $lead))->assertRedirect(route('login'));
    $this->put(route("{$prefix}.details.update", $lead), [])->assertRedirect(route('login'));

    $member = makeOperator();

    $this->actingAs($member)->get(route("{$prefix}.edit", $lead))->assertForbidden();
    $this->actingAs($member)->put(route("{$prefix}.details.update", $lead), ['business_name' => 'Hacked'])->assertForbidden();

    expect($lead->refresh()->business_name)->not->toBe('Hacked');
})->with(['vending', 'coffee']);

test('the vending edit page is filled in and offers the saved choices', function () {
    $lead = editableVendingLead(['location_type' => 'Retired type', 'machine_interests' => ['Old machine', 'Snack']]);

    $this->actingAs($this->admin)
        ->get(route('admin.vending-requests.edit', $lead))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/vending-requests/edit')
            ->where('vendingRequest.business_name', 'Old Business')
            ->where('vendingRequest.is_sold', false)
            ->where('locationTypes', fn ($types) => collect($types)->contains('Retired type') && collect($types)->contains('Gym'))
            ->where('machineInterests', fn ($interests) => collect($interests)->contains('Old machine')));
});

test('an admin corrects a vending lead', function () {
    $lead = editableVendingLead();

    $this->actingAs($this->admin)
        ->put(route('admin.vending-requests.details.update', $lead), vendingEditPayload($lead, [
            'business_name' => 'New Business',
            'location_type' => 'Gym',
            'contact_name' => 'New Contact',
            'email' => 'new@example.com',
            'phone' => '(713) 555-9999',
            'employees_on_site' => 42,
            'machine_interests' => ['Coffee'],
            'address_or_zip' => '500 Elm St, Dallas, TX 75001',
            'address' => '500 Elm St',
            'city' => 'Dallas',
            'postal_code' => '75001',
            'latitude' => 32.7766642,
            'longitude' => -96.7969879,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.vending-requests.show', $lead));

    $lead->refresh();

    expect($lead->business_name)->toBe('New Business')
        ->and($lead->location_type)->toBe('Gym')
        ->and($lead->contact_name)->toBe('New Contact')
        ->and($lead->email)->toBe('new@example.com')
        ->and($lead->phone)->toBe('(713) 555-9999')
        ->and($lead->employees_on_site)->toBe(42)
        ->and($lead->machine_interests)->toBe(['Coffee'])
        ->and($lead->city)->toBe('Dallas')
        ->and($lead->address_or_zip)->toBe('500 Elm St, Dallas, TX 75001')
        ->and((float) $lead->latitude)->toBe(32.7766642);
});

test('editing never changes price, status or consent, and notifies nobody', function () {
    $lead = editableVendingLead(['price' => null, 'sms_consent' => false]);

    $this->actingAs($this->admin)
        ->put(route('admin.vending-requests.details.update', $lead), vendingEditPayload($lead, [
            'business_name' => 'Renamed',
            'price' => 999,
            'status' => 'reviewed',
            'sms_consent' => true,
            'terms_accepted' => false,
        ]))
        ->assertSessionHasNoErrors();

    $lead->refresh();

    expect($lead->business_name)->toBe('Renamed')
        ->and($lead->price)->toBeNull()
        ->and($lead->status)->toBe(VendingRequest::STATUS_NEW)
        ->and($lead->sms_consent)->toBeFalse()
        ->and($lead->terms_accepted)->toBeTrue();

    Mail::assertNothingOutgoing();
    Queue::assertNothingPushed();
});

test('a sold lead can be corrected and the buyer sees the new details', function () {
    $lead = editableVendingLead();
    $buyer = makeOperator();
    LeadPurchase::factory()->create(['user_id' => $buyer->id, 'leadable_type' => 'vending', 'leadable_id' => $lead->id, 'price' => 150]);

    $this->actingAs($this->admin)
        ->get(route('admin.vending-requests.edit', $lead))
        ->assertInertia(fn (Assert $page) => $page->where('vendingRequest.is_sold', true));

    $this->actingAs($this->admin)
        ->put(route('admin.vending-requests.details.update', $lead), vendingEditPayload($lead, ['phone' => '(713) 555-1111', 'contact_name' => 'Fixed Contact']))
        ->assertSessionHasNoErrors();

    $this->actingAs($buyer)
        ->get(route('leads.purchased'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('purchasedLeads.0.contact_phone', '(713) 555-1111')
            ->where('purchasedLeads.0.contact_name', 'Fixed Contact'));

    expect($lead->refresh()->price)->toBe(150);
    Mail::assertNothingOutgoing();
    Queue::assertNothingPushed();
});

test('invalid details are refused', function (array $changes, string $field) {
    $lead = editableVendingLead();

    $this->actingAs($this->admin)
        ->put(route('admin.vending-requests.details.update', $lead), vendingEditPayload($lead, $changes))
        ->assertSessionHasErrors($field);

    expect($lead->refresh()->business_name)->toBe('Old Business')
        ->and($lead->city)->toBe('Houston');
})->with([
    'no business name' => [['business_name' => ''], 'business_name'],
    'bad email' => [['email' => 'nope'], 'email'],
    'bad phone' => [['phone' => 'call me'], 'phone'],
    'no machines' => [['machine_interests' => []], 'machine_interests'],
    'unknown location type' => [['location_type' => 'Spaceport'], 'location_type'],
    'address typed but not picked' => [['city' => '', 'state' => '', 'latitude' => null, 'longitude' => null], 'city'],
    'new city without map position' => [['city' => 'Dallas', 'latitude' => null, 'longitude' => null], 'latitude'],
]);

test('an older lead without a map position can be edited without picking a new address', function () {
    $lead = editableVendingLead(['latitude' => null, 'longitude' => null, 'city' => null, 'state' => null, 'address_or_zip' => '77002']);

    $this->actingAs($this->admin)
        ->put(route('admin.vending-requests.details.update', $lead), vendingEditPayload($lead, ['business_name' => 'Still Editable']))
        ->assertSessionHasNoErrors();

    $lead->refresh();

    expect($lead->business_name)->toBe('Still Editable')
        ->and($lead->address_or_zip)->toBe('77002')
        ->and($lead->city)->toBeNull();
});

test('saved values that are no longer offered do not block an edit', function () {
    $retired = editableVendingLead(['location_type' => 'Retired type', 'machine_interests' => ['Old machine']]);
    $other = editableVendingLead(['location_type' => VendingRequest::OTHER_LOCATION_TYPE, 'location_type_note' => null]);

    foreach ([$retired, $other] as $lead) {
        $this->actingAs($this->admin)
            ->put(route('admin.vending-requests.details.update', $lead), vendingEditPayload($lead, ['business_name' => 'Updated']))
            ->assertSessionHasNoErrors();
    }

    expect($retired->refresh()->location_type)->toBe('Retired type')
        ->and($retired->machine_interests)->toBe(['Old machine'])
        ->and($other->refresh()->business_name)->toBe('Updated');
});

test('the switch reason is cleared when there is no vending to switch from', function () {
    $lead = editableVendingLead(['existing_vending' => 'Yes, want to switch', 'switch_reason' => 'Poor service']);

    $this->actingAs($this->admin)
        ->put(route('admin.vending-requests.details.update', $lead), vendingEditPayload($lead, ['existing_vending' => 'No']))
        ->assertSessionHasNoErrors();

    expect($lead->refresh()->switch_reason)->toBeNull();
});

test('an admin corrects a coffee lead, also after it is sold', function () {
    $lead = CoffeeServiceRequest::factory()->create(['price' => 150]);
    LeadPurchase::factory()->create(['leadable_type' => 'coffee', 'leadable_id' => $lead->id]);

    $this->actingAs($this->admin)
        ->get(route('admin.coffee-service-requests.edit', $lead))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/coffee-service-requests/edit')
            ->where('coffeeServiceRequest.is_sold', true));

    $this->actingAs($this->admin)
        ->put(route('admin.coffee-service-requests.details.update', $lead), coffeeEditPayload($lead, [
            'business_name' => 'New Offices',
            'email' => 'fixed@example.com',
            'notes' => '  Call first.  ',
            'zip_code' => '75001',
            'city' => 'Dallas',
            'postal_code' => '75001',
            'latitude' => 32.7766642,
            'longitude' => -96.7969879,
            'price' => 999,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.coffee-service-requests.show', $lead));

    $lead->refresh();

    expect($lead->business_name)->toBe('New Offices')
        ->and($lead->email)->toBe('fixed@example.com')
        ->and($lead->notes)->toBe('Call first.')
        ->and($lead->city)->toBe('Dallas')
        ->and($lead->zip_code)->toBe('75001')
        ->and($lead->price)->toBe(150);

    Mail::assertNothingOutgoing();
    Queue::assertNothingPushed();
});

test('a coffee lead with a long saved zip label stays editable', function () {
    $lead = CoffeeServiceRequest::factory()->create(['zip_code' => 'Corpus Christi, Texas', 'postal_code' => null]);

    $this->actingAs($this->admin)
        ->put(route('admin.coffee-service-requests.details.update', $lead), coffeeEditPayload($lead, ['business_name' => 'Updated']))
        ->assertSessionHasNoErrors();

    expect($lead->refresh()->zip_code)->toBe('Corpus Christi, Texas')
        ->and($lead->business_name)->toBe('Updated');
});

test('a coffee edit with missing details is refused', function () {
    $lead = CoffeeServiceRequest::factory()->create(['business_name' => 'Kept']);

    $this->actingAs($this->admin)
        ->put(route('admin.coffee-service-requests.details.update', $lead), coffeeEditPayload($lead, ['business_name' => '', 'contact_name' => '', 'email' => '']))
        ->assertSessionHasErrors(['business_name', 'contact_name', 'email']);

    expect($lead->refresh()->business_name)->toBe('Kept');
});
