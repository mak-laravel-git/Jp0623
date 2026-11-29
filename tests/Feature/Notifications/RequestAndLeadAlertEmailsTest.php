<?php

use App\Enums\RoleEnum;
use App\Mail\Notices\AdminNewRequestMail;
use App\Mail\Notices\NewLeadNearbyMail;
use App\Mail\Notices\RequestReceivedMail;
use App\Models\ContactMessage;
use App\Models\LeadPurchase;
use App\Models\LocationType;
use App\Models\OperatorProfile;
use App\Models\User;
use App\Models\VendingRequest;
use App\Services\NearbyOperatorEmailNotifier;
use App\Services\VendingRequestService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    LocationType::factory()->create(['name' => 'Business / office', 'is_active' => true]);
    config(['notifications.admin_email' => 'admin@example.com', 'services.twilio.enabled' => false]);
    Mail::fake();
});

/**
 * A verified member in Houston.
 */
function houstonMember(array $profile = []): User
{
    return makeOperator($profile + ['latitude' => 29.76, 'longitude' => -95.37, 'phone' => null]);
}

/**
 * A valid submission of one of the three public forms.
 *
 * @return array<string, mixed>
 */
function publicFormPayload(string $kind, array $overrides = []): array
{
    $location = [
        'address' => '100 Main St',
        'city' => 'Houston',
        'state' => 'TX',
        'postal_code' => '77002',
        'latitude' => 29.7604,
        'longitude' => -95.3698,
    ];
    $common = [
        'email' => 'jane@example.com',
        'phone' => '(555) 555-5555',
        'terms_accepted' => true,
    ];

    return $overrides + $common + match ($kind) {
        'vending' => $location + [
            'location_type' => 'Business / office',
            'business_name' => 'Riverside Logistics',
            'address_or_zip' => '100 Main St, Houston, TX 77002',
            'employees_on_site' => 60,
            'daily_visitors' => 150,
            'placement' => 'Inside',
            'food_on_site' => 'No',
            'comparing_quotes' => 'No',
            'machine_interests' => ['Snack', 'Drinks'],
            'machine_count' => '2',
            'existing_vending' => 'No',
            'contact_name' => 'Jane Doe',
        ],
        'coffee' => $location + [
            'business_name' => 'Harbor Offices',
            'zip_code' => '77002',
            'contact_name' => 'Jane Doe',
        ],
        default => [
            'name' => 'Jane Doe',
            'topic' => ContactMessage::TOPICS[0],
            'message' => 'We need vending for our warehouse break room.',
        ],
    };
}

test('each public form emails the sender a confirmation and the admins the details', function (string $route, string $kind) {
    $this->post(route($route), publicFormPayload($kind))->assertSessionHasNoErrors();

    Mail::assertQueued(RequestReceivedMail::class, fn (RequestReceivedMail $mail): bool => $mail->hasTo('jane@example.com') && $mail->kind === $kind);
    Mail::assertQueued(AdminNewRequestMail::class, fn (AdminNewRequestMail $mail): bool => $mail->hasTo('admin@example.com') && $mail->fields['Email'] === 'jane@example.com');
})->with([
    'vending' => ['vending-requests.store', RequestReceivedMail::VENDING],
    'coffee' => ['coffee-service-requests.store', RequestReceivedMail::COFFEE],
    'contact' => ['contact.store', RequestReceivedMail::CONTACT],
]);

test('the confirmation never repeats what was typed', function () {
    $this->post(route('contact.store'), publicFormPayload('contact', ['name' => 'Buy cheap pills', 'message' => 'Visit my spam website now please']));

    $confirmation = Mail::queued(RequestReceivedMail::class)->sole();

    expect($confirmation->render())->not->toContain('pills')->not->toContain('spam website');
});

test('the request is saved even when mail is broken', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('Mail server unavailable'));

    $this->post(route('contact.store'), publicFormPayload('contact'))
        ->assertRedirect(route('contact', ['sent' => 1]));

    expect(ContactMessage::query()->count())->toBe(1);
});

test('a lead an admin adds does not send the request emails', function () {
    app(VendingRequestService::class)->create(VendingRequest::factory()->raw());

    Mail::assertNotQueued(RequestReceivedMail::class);
    Mail::assertNotQueued(AdminNewRequestMail::class);
});

test('a newly priced lead emails nearby members who want alerts, without any contact detail', function () {
    $near = houstonMember();
    houstonMember(['latitude' => 40.71, 'longitude' => -74.0]);
    houstonMember(['email_lead_alerts' => false]);
    houstonMember()->forceFill(['email_verified_at' => null])->save();
    $admin = User::factory()->create();
    $admin->assignRole(RoleEnum::SUPER_ADMIN->value);
    OperatorProfile::factory()->create(['user_id' => $admin->id, 'latitude' => 29.76, 'longitude' => -95.37]);

    $lead = VendingRequest::factory()->create(['price' => null, 'business_name' => 'Secret Gym', 'contact_name' => 'Hidden Person', 'phone' => '7135550123', 'email' => 'secret@example.com']);

    app(VendingRequestService::class)->update($lead, ['price' => 200]);

    Mail::assertQueued(NewLeadNearbyMail::class, 1);

    $mail = Mail::queued(NewLeadNearbyMail::class)->sole();
    $html = $mail->render();

    expect($mail->hasTo($near->email))->toBeTrue()
        ->and($mail->price)->toBe(200)
        ->and($html)->toContain(route('lead-listings.show', "V-{$lead->id}"))
        ->and($html)->not->toContain('Secret Gym')
        ->not->toContain('Hidden Person')
        ->not->toContain('7135550123')
        ->not->toContain('secret@example.com')
        ->not->toContain('100 Main St');
});

test('a lead is only ever announced once', function () {
    houstonMember();
    $lead = VendingRequest::factory()->create();

    $notifier = app(NearbyOperatorEmailNotifier::class);

    expect($notifier->notify('vending', $lead->id))->toBe(1)
        ->and($notifier->notify('vending', $lead->id))->toBe(0);

    Mail::assertQueued(NewLeadNearbyMail::class, 1);
});

test('a sold lead or one without a price is not announced', function () {
    houstonMember();
    $sold = VendingRequest::factory()->create();
    LeadPurchase::factory()->create(['leadable_type' => 'vending', 'leadable_id' => $sold->id]);
    $unpriced = VendingRequest::factory()->create(['price' => null]);

    app(NearbyOperatorEmailNotifier::class)->notify('vending', $sold->id);
    app(NearbyOperatorEmailNotifier::class)->notify('vending', $unpriced->id);

    Mail::assertNotQueued(NewLeadNearbyMail::class);
});

test('a member switches lead emails off and on from account info', function () {
    $member = houstonMember();

    $this->actingAs($member)
        ->put(route('account.lead-alerts.update'), ['email_lead_alerts' => false])
        ->assertSessionHasNoErrors();

    expect($member->operatorProfile->refresh()->email_lead_alerts)->toBeFalse();

    $this->actingAs($member)->put(route('account.lead-alerts.update'), ['email_lead_alerts' => true]);

    expect($member->operatorProfile->refresh()->email_lead_alerts)->toBeTrue();
});

test('guests cannot change lead emails', function () {
    $this->put(route('account.lead-alerts.update'), ['email_lead_alerts' => false])->assertRedirect(route('login'));
});
