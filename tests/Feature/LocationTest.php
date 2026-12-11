<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Province;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    private Province $province;

    private City $city;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Passport::actingAs(User::where('email', 'admin@enllantafacil.com')->firstOrFail(), [], 'api');

        $this->country = Country::create(['name' => 'Ecuador', 'iso_code' => 'EC']);
        $this->province = Province::create(['country_id' => $this->country->id, 'name' => 'Pichincha', 'region' => 'Sierra']);
        $this->city = City::create(['province_id' => $this->province->id, 'name' => 'Quito']);
        $this->customer = Customer::create(['document_number' => '1710034065', 'name' => 'Cliente Uno']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sucursal Norte',
            'owner_type' => 'customer',
            'owner_id' => $this->customer->id,
            'contacts' => [
                ['type' => 'phone', 'value' => '022345678', 'contact_name' => 'María Pérez'],
                ['type' => 'email', 'value' => 'norte@cliente.com'],
            ],
            'addresses' => [[
                'country_id' => $this->country->id,
                'province_id' => $this->province->id,
                'city_id' => $this->city->id,
                'sector' => 'La Carolina',
                'main_street' => 'Av. de la Prensa',
                'number' => 'N45-123',
                'secondary_street' => 'Río Coca',
            ]],
            'schedules' => [
                ['day_of_week' => 1, 'opens_at' => '08:00', 'closes_at' => '13:00'],
                ['day_of_week' => 1, 'opens_at' => '14:00', 'closes_at' => '18:00'],
            ],
        ], $overrides);
    }

    public function test_first_location_of_an_owner_becomes_main_and_children_are_saved(): void
    {
        $response = $this->postJson('/api/locations', $this->payload())->assertCreated();

        $response->assertJsonPath('is_main', true)
            ->assertJsonPath('owner_type', 'customer')
            ->assertJsonPath('is_own', false)
            ->assertJsonCount(2, 'contacts')
            ->assertJsonCount(2, 'schedules')
            ->assertJsonPath('addresses.0.city.name', 'Quito')
            ->assertJsonPath('schedules.0.opens_at', '08:00');
    }

    public function test_marking_another_location_as_main_demotes_the_previous_one(): void
    {
        $first = $this->postJson('/api/locations', $this->payload())->json('id');
        $second = $this->postJson('/api/locations', $this->payload(['name' => 'Sucursal Sur']))
            ->assertJsonPath('is_main', false)
            ->json('id');

        $this->putJson("/api/locations/$second", ['is_main' => true])
            ->assertOk()
            ->assertJsonPath('is_main', true);

        $this->assertFalse(Location::find($first)->is_main);
    }

    public function test_main_location_cannot_be_unmarked_or_deleted_while_others_exist(): void
    {
        $main = $this->postJson('/api/locations', $this->payload())->json('id');
        $other = $this->postJson('/api/locations', $this->payload(['name' => 'Sucursal Sur']))->json('id');

        $this->putJson("/api/locations/$main", ['is_main' => false])->assertUnprocessable();
        $this->deleteJson("/api/locations/$main")->assertStatus(409);

        $this->putJson("/api/locations/$other", ['is_main' => true])->assertOk();
        $this->deleteJson("/api/locations/$main")->assertNoContent();
        $this->assertSoftDeleted('locations', ['id' => $main]);
    }

    public function test_own_company_locations_have_their_own_main(): void
    {
        $this->postJson('/api/locations', $this->payload(['owner_type' => null, 'owner_id' => null]))
            ->assertCreated()
            ->assertJsonPath('is_own', true)
            ->assertJsonPath('is_main', true);

        $this->postJson('/api/locations', $this->payload())->assertJsonPath('is_main', true);
    }

    public function test_province_must_belong_to_the_country(): void
    {
        $other = Country::create(['name' => 'Perú', 'iso_code' => 'PE']);
        $addresses = $this->payload()['addresses'];
        $addresses[0]['country_id'] = $other->id;

        $this->postJson('/api/locations', $this->payload(['addresses' => $addresses]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('addresses.0.province_id');
    }

    public function test_overlapping_schedules_are_rejected(): void
    {
        $schedules = [
            ['day_of_week' => 2, 'opens_at' => '08:00', 'closes_at' => '13:00'],
            ['day_of_week' => 2, 'opens_at' => '12:00', 'closes_at' => '18:00'],
        ];

        $this->postJson('/api/locations', $this->payload(['schedules' => $schedules]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedules.1.opens_at');
    }

    public function test_update_replaces_only_the_collections_that_are_sent(): void
    {
        $id = $this->postJson('/api/locations', $this->payload())->json('id');

        $this->putJson("/api/locations/$id", [
            'contacts' => [['type' => 'whatsapp', 'value' => '+593991234567']],
        ])->assertOk()
            ->assertJsonCount(1, 'contacts')
            ->assertJsonCount(2, 'schedules');
    }

    public function test_owner_cannot_be_changed_on_update(): void
    {
        $id = $this->postJson('/api/locations', $this->payload())->json('id');
        $other = Customer::create(['document_number' => '1790011674001', 'document_type' => 'ruc', 'name' => 'Cliente Dos']);

        $this->putJson("/api/locations/$id", ['owner_type' => 'customer', 'owner_id' => $other->id])
            ->assertOk()
            ->assertJsonPath('owner_id', $this->customer->id);
    }
}
