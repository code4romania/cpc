<?php

use App\Enums\OrganizationType;
use App\Filament\Resources\Organizations\Pages\CreateOrganization;
use App\Filament\Resources\Organizations\Pages\EditOrganization;
use App\Models\County;
use App\Models\Organization;
use App\Models\OrganizationLocation;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('organization cards group the phones and emails of each location', function () {
    $organization = Organization::factory()->create(['name' => 'Organizație cu două sedii', 'is_published' => true]);

    OrganizationLocation::factory()->for($organization)->create([
        'name' => 'Sediul central',
        'address' => 'Strada Unu 1, București',
        'phones' => ['0721 000 001', '0721 000 002'],
        'emails' => ['contact@example.org'],
        'sort_order' => 0,
    ]);
    OrganizationLocation::factory()->for($organization)->create([
        'name' => 'Filiala Cluj',
        'address' => 'Strada Doi 2, Cluj-Napoca',
        'phones' => ['0264 000 003'],
        'emails' => ['cluj@example.org'],
        'sort_order' => 1,
    ]);

    $html = Livewire::test('pages::organizations-index')
        ->set('search', $organization->name)
        ->assertSee('href="tel:0721000001"', false)
        ->assertSee('href="tel:0721000002"', false)
        ->assertSee('href="tel:0264000003"', false)
        ->assertSee('href="mailto:contact@example.org"', false)
        ->assertSee('href="mailto:cluj@example.org"', false)
        ->html();

    expect(substr_count($html, 'data-organization-location'))->toBe(2)
        ->and(strpos($html, 'Sediul central'))->toBeLessThan(strpos($html, '0721 000 002'))
        ->and(strpos($html, '0721 000 002'))->toBeLessThan(strpos($html, 'Filiala Cluj'))
        ->and(strpos($html, 'Filiala Cluj'))->toBeLessThan(strpos($html, '0264 000 003'));
});

test('organization cards still show the city and county without any location', function () {
    $organization = Organization::factory()->create([
        'name' => 'Organizație fără locații',
        'city' => 'Brăila',
        'is_published' => true,
    ]);

    Livewire::test('pages::organizations-index')
        ->set('search', $organization->name)
        ->assertSee('Brăila')
        ->assertDontSee('data-organization-location', false);
});

test('organization cards show the logo next to the type icon when one is uploaded', function () {
    Storage::fake('public');

    $withLogo = Organization::factory()->create(['name' => 'Organizație cu siglă', 'is_published' => true]);
    $withLogo->addMediaFromString('fake-image-content')->usingFileName('logo.png')->toMediaCollection('logo');

    Organization::factory()->create(['name' => 'Organizație fără siglă', 'is_published' => true]);

    Livewire::test('pages::organizations-index')
        ->set('search', 'cu siglă')
        ->assertSee('data-organization-logo', false)
        ->assertSee($withLogo->fresh()->logo_url, false);

    Livewire::test('pages::organizations-index')
        ->set('search', 'fără siglă')
        ->assertDontSee('data-organization-logo', false);
});

test('admin can save several locations and a logo for an organization', function () {
    Storage::fake('public');

    $this->actingAs(User::factory()->admin()->create());

    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateOrganization::class)
        ->fillForm([
            'name' => 'Organizație din admin',
            'city' => 'Iași',
            'county_id' => County::factory()->create()->id,
            'organization_type' => OrganizationType::Ngo->value,
            'locations' => [
                ['name' => 'Sediul central', 'address' => 'Strada Trei 3, Iași', 'phones' => ['0232 000 001', '0232 000 002'], 'emails' => ['iasi@example.org']],
                ['name' => 'Punct de lucru Pașcani', 'address' => 'Strada Patru 4, Pașcani', 'phones' => ['0232 000 003'], 'emails' => []],
            ],
            'logo' => [UploadedFile::fake()->image('logo.png')],
            'is_published' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $undoRepeaterFake();

    $organization = Organization::query()->where('name', 'Organizație din admin')->firstOrFail();

    expect($organization->locations)->toHaveCount(2)
        ->and($organization->locations[0]->name)->toBe('Sediul central')
        ->and($organization->locations[0]->phones)->toBe(['0232 000 001', '0232 000 002'])
        ->and($organization->locations[0]->emails)->toBe(['iasi@example.org'])
        ->and($organization->locations[1]->address)->toBe('Strada Patru 4, Pașcani')
        ->and($organization->logo_url)->not->toBeNull();
});

test('admin cannot save a location with an invalid email address', function () {
    $this->actingAs(User::factory()->admin()->create());

    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateOrganization::class)
        ->fillForm([
            'name' => 'Organizație cu email greșit',
            'city' => 'Iași',
            'organization_type' => OrganizationType::Ngo->value,
            'locations' => [
                ['address' => 'Strada Cinci 5, Iași', 'phones' => [], 'emails' => ['not-an-email']],
            ],
            'is_published' => true,
        ])
        ->call('create')
        ->assertHasFormErrors();

    $undoRepeaterFake();

    expect(Organization::query()->where('name', 'Organizație cu email greșit')->exists())->toBeFalse();
});

test('admin sees the existing locations when editing an organization', function () {
    $this->actingAs(User::factory()->admin()->create());

    $organization = Organization::factory()->create();
    OrganizationLocation::factory()->for($organization)->create(['address' => 'Strada Șase 6, Brașov']);

    Livewire::test(EditOrganization::class, ['record' => $organization->id])
        ->assertSee('Strada Șase 6, Brașov');
});

test('deleting an organization deletes its locations', function () {
    $location = OrganizationLocation::factory()->create();

    $location->organization->delete();

    expect(OrganizationLocation::query()->whereKey($location->id)->exists())->toBeFalse();
});
