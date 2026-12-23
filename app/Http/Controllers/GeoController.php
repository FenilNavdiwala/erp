<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GeoController extends Controller
{
    /**
     * Get list of countries
     */
    public function getCountries(Request $request): JsonResponse
    {
        $query = Country::query();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%");
        }

        $countries = $query->orderBy('name')->get(['id', 'name', 'code', 'phone_code']);
        return response()->json($countries);
    }

    /**
     * Get a specific country by ID
     */
    public function getCountry(Country $country): JsonResponse
    {
        return response()->json($country->load('states'));
    }

    /**
     * Create a new country
     */
    public function storeCountry(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:countries,name'],
            'code' => ['nullable', 'string', 'max:5', 'unique:countries,code'],
            'phone_code' => ['nullable', 'string', 'max:10'],
        ]);

        $country = Country::create([
            'name' => trim($data['name']),
            'code' => !empty($data['code']) ? strtoupper(trim($data['code'])) : null,
            'phone_code' => $data['phone_code'] ?? null,
        ]);

        return response()->json([
            'message' => 'Country created successfully.',
            'country' => $country,
        ], 201);
    }

    /**
     * Get states for a country
     */
    public function getStates(Request $request): JsonResponse
    {
        $countryId = $request->input('country_id');
        $query = State::with('country');

        if ($countryId) {
            $query->where('country_id', $countryId);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%");
            });
        }

        $states = $query->orderBy('name')->get(['id', 'country_id', 'name', 'code']);
        return response()->json($states);
    }

    /**
     * Get a specific state by ID
     */
    public function getState(State $state): JsonResponse
    {
        return response()->json($state->load(['country', 'cities']));
    }

    /**
     * Create a new state
     */
    public function storeState(Request $request): JsonResponse
    {
        $data = $request->validate([
            'country_id' => ['required', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:10'],
        ]);

        $state = State::firstOrCreate(
            ['country_id' => $data['country_id'], 'name' => trim($data['name'])],
            ['code' => !empty($data['code']) ? strtoupper(trim($data['code'])) : null]
        );

        return response()->json([
            'message' => 'State added successfully.',
            'state' => $state,
        ], 201);
    }

    /**
     * Get cities for a state
     */
    public function getCities(Request $request): JsonResponse
    {
        $stateId = $request->input('state_id');
        $query = City::with('state');

        if ($stateId) {
            $query->where('state_id', $stateId);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        $cities = $query->orderBy('name')->get(['id', 'state_id', 'name']);
        return response()->json($cities);
    }

    /**
     * Get a specific city by ID
     */
    public function getCity(City $city): JsonResponse
    {
        return response()->json($city->load(['state.country']));
    }

    /**
     * Create a new city if not already present
     */
    public function storeCity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'state_id' => ['required', 'exists:states,id'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        $city = City::firstOrCreate(
            ['state_id' => $data['state_id'], 'name' => trim($data['name'])],
            ['name' => trim($data['name'])]
        );

        return response()->json([
            'message' => 'City added successfully.',
            'city' => $city,
        ], 201);
    }
}
