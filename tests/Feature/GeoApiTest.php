<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeoApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_geo_apis_return_cascading_data_correctly(): void
    {
        $india = Country::create(['name' => 'India', 'code' => 'IN']);
        $usa = Country::create(['name' => 'United States', 'code' => 'US']);

        $mh = State::create(['country_id' => $india->id, 'name' => 'Maharashtra']);
        $gj = State::create(['country_id' => $india->id, 'name' => 'Gujarat']);

        $pune = City::create(['state_id' => $mh->id, 'name' => 'Pune']);
        $mumbai = City::create(['state_id' => $mh->id, 'name' => 'Mumbai']);
        $surat = City::create(['state_id' => $gj->id, 'name' => 'Surat']);

        // 1. Get Countries
        $response = $this->getJson('/api/countries');
        $response->assertStatus(200);
        $response->assertJsonCount(2);

        // 2. Get States for India
        $stateResponse = $this->getJson("/api/states?country_id={$india->id}");
        $stateResponse->assertStatus(200);
        $stateResponse->assertJsonCount(2);
        $stateResponse->assertJsonFragment(['name' => 'Maharashtra']);

        // 3. Get Cities for Maharashtra
        $cityResponse = $this->getJson("/api/cities?state_id={$mh->id}");
        $cityResponse->assertStatus(200);
        $cityResponse->assertJsonCount(2);
        $cityResponse->assertJsonFragment(['name' => 'Pune']);
        $cityResponse->assertJsonMissing(['name' => 'Surat']);
    }
}
