<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Database\Seeder;

class GeoDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Countries
        $india = Country::firstOrCreate(
            ['name' => 'India'],
            ['code' => 'IN', 'phone_code' => '+91']
        );

        Country::firstOrCreate(['name' => 'United States'], ['code' => 'US', 'phone_code' => '+1']);
        Country::firstOrCreate(['name' => 'United Arab Emirates'], ['code' => 'AE', 'phone_code' => '+971']);
        Country::firstOrCreate(['name' => 'Germany'], ['code' => 'DE', 'phone_code' => '+49']);
        Country::firstOrCreate(['name' => 'United Kingdom'], ['code' => 'GB', 'phone_code' => '+44']);
        Country::firstOrCreate(['name' => 'Japan'], ['code' => 'JP', 'phone_code' => '+81']);

        // 2. All 28 States + 8 Union Territories for India
        $statesData = [
            'Maharashtra' => [
                'code' => 'MH',
                'cities' => [
                    'Mumbai', 'Pune', 'Thane', 'Navi Mumbai', 'Nashik',
                    'Chhatrapati Sambhajinagar (Aurangabad)', 'Nagpur', 'Kolhapur',
                    'Solapur', 'Ahmednagar', 'Jalgaon', 'Amravati', 'Tarapur', 'Boisar', 'Bhiwandi',
                    'Panvel', 'Satara', 'Sangli', 'Chandrapur', 'Nanded'
                ],
            ],
            'Gujarat' => [
                'code' => 'GJ',
                'cities' => [
                    'Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Bharuch',
                    'Ankleshwar', 'Vapi', 'Gandhidham', 'Jamnagar', 'Bhavnagar',
                    'Morbi', 'Sanand', 'Halol', 'Gandhinagar', 'Valsad', 'Mehsana'
                ],
            ],
            'Karnataka' => [
                'code' => 'KA',
                'cities' => [
                    'Bengaluru', 'Mysuru', 'Hubballi', 'Dharwad', 'Mangaluru',
                    'Belagavi', 'Ballari', 'Tumakuru', 'Shivamogga', 'Davangere', 'Bidar'
                ],
            ],
            'Tamil Nadu' => [
                'code' => 'TN',
                'cities' => [
                    'Chennai', 'Coimbatore', 'Madurai', 'Tiruchirappalli',
                    'Salem', 'Tiruppur', 'Erode', 'Hosur', 'Sriperumbudur',
                    'Vellore', 'Thoothukudi', 'Ranipet'
                ],
            ],
            'Rajasthan' => [
                'code' => 'RJ',
                'cities' => [
                    'Jaipur', 'Jodhpur', 'Kota', 'Bhiwadi', 'Udaipur', 'Alwar', 'Ajmer',
                    'Bikaner', 'Neemrana', 'Bhilwara', 'Sikar'
                ],
            ],
            'Madhya Pradesh' => [
                'code' => 'MP',
                'cities' => [
                    'Indore', 'Bhopal', 'Pithampur', 'Jabalpur', 'Gwalior', 'Dewas', 'Ujjain',
                    'Satna', 'Ratlam', 'Sagar', 'Singrauli'
                ],
            ],
            'Uttar Pradesh' => [
                'code' => 'UP',
                'cities' => [
                    'Noida', 'Greater Noida', 'Ghaziabad', 'Kanpur', 'Lucknow', 'Agra',
                    'Varanasi', 'Meerut', 'Aligarh', 'Moradabad', 'Bareilly', 'Prayagraj', 'Gorakhpur'
                ],
            ],
            'Delhi' => [
                'code' => 'DL',
                'cities' => [
                    'New Delhi', 'North Delhi', 'South Delhi', 'East Delhi', 'West Delhi', 'Central Delhi', 'Okhla'
                ],
            ],
            'Haryana' => [
                'code' => 'HR',
                'cities' => [
                    'Gurugram', 'Faridabad', 'Panipat', 'Sonipat', 'Ambala', 'Hisar',
                    'Manesar', 'Rohtak', 'Karnal', 'Yamunanagar', 'Panchkula'
                ],
            ],
            'Punjab' => [
                'code' => 'PB',
                'cities' => [
                    'Ludhiana', 'Amritsar', 'Jalandhar', 'Patiala', 'Mohali', 'Bathinda', 'Pathankot', 'Mandi Gobindgarh'
                ],
            ],
            'Telangana' => [
                'code' => 'TS',
                'cities' => [
                    'Hyderabad', 'Secunderabad', 'Warangal', 'Nizamabad', 'Medak', 'Karimnagar', 'Khammam', 'Ramagundam'
                ],
            ],
            'Andhra Pradesh' => [
                'code' => 'AP',
                'cities' => [
                    'Visakhapatnam', 'Vijayawada', 'Guntur', 'Nellore', 'Tirupati', 'Kakinada', 'Rajahmundry', 'Kurnool', 'Anantapur'
                ],
            ],
            'West Bengal' => [
                'code' => 'WB',
                'cities' => [
                    'Kolkata', 'Howrah', 'Durgapur', 'Asansol', 'Siliguri', 'Haldia', 'Kharagpur', 'Bardhaman'
                ],
            ],
            'Odisha' => [
                'code' => 'OD',
                'cities' => [
                    'Bhubaneswar', 'Cuttack', 'Rourkela', 'Sambalpur', 'Jharsuguda', 'Balasore', 'Angul', 'Paradip'
                ],
            ],
            'Jharkhand' => [
                'code' => 'JH',
                'cities' => [
                    'Ranchi', 'Jamshedpur', 'Dhanbad', 'Bokaro Steel City', 'Deoghar', 'Hazaribagh', 'Ramgarh'
                ],
            ],
            'Chhattisgarh' => [
                'code' => 'CG',
                'cities' => [
                    'Raipur', 'Bhilai', 'Bilaspur', 'Korba', 'Durg', 'Rajnandgaon', 'Raigarh'
                ],
            ],
            'Kerala' => [
                'code' => 'KL',
                'cities' => [
                    'Kochi', 'Thiruvananthapuram', 'Kozhikode', 'Thrissur', 'Kollam', 'Palakkad', 'Kannur', 'Alappuzha'
                ],
            ],
            'Bihar' => [
                'code' => 'BR',
                'cities' => [
                    'Patna', 'Gaya', 'Bhagalpur', 'Muzaffarpur', 'Darbhanga', 'Purnia', 'Begusarai'
                ],
            ],
            'Assam' => [
                'code' => 'AS',
                'cities' => [
                    'Guwahati', 'Silchar', 'Dibrugarh', 'Jorhat', 'Nagaon', 'Tinsukia', 'Bongaigaon'
                ],
            ],
            'Uttarakhand' => [
                'code' => 'UK',
                'cities' => [
                    'Dehradun', 'Haridwar', 'Roorkee', 'Pantnagar', 'Rudrapur', 'Haldwani', 'Kashipur'
                ],
            ],
            'Himachal Pradesh' => [
                'code' => 'HP',
                'cities' => [
                    'Shimla', 'Baddi', 'Solan', 'Dharamshala', 'Mandi', 'Kullu', 'Una', 'Parwanoo'
                ],
            ],
            'Goa' => [
                'code' => 'GA',
                'cities' => [
                    'Panaji', 'Margao', 'Vasco da Gama', 'Mapusa', 'Ponda', 'Kundaim'
                ],
            ],
            'Jammu and Kashmir' => [
                'code' => 'JK',
                'cities' => [
                    'Srinagar', 'Jammu', 'Anantnag', 'Baramulla', 'Kathua', 'Udhampur', 'Samba'
                ],
            ],
            'Chandigarh' => [
                'code' => 'CH',
                'cities' => ['Chandigarh'],
            ],
            'Dadra and Nagar Haveli and Daman and Diu' => [
                'code' => 'DN',
                'cities' => ['Silvassa', 'Daman', 'Diu'],
            ],
            'Puducherry' => [
                'code' => 'PY',
                'cities' => ['Puducherry', 'Karaikal', 'Yanam', 'Mahe'],
            ],
            'Tripura' => [
                'code' => 'TR',
                'cities' => ['Agartala', 'Udaipur', 'Dharmanagar'],
            ],
            'Meghalaya' => [
                'code' => 'ML',
                'cities' => ['Shillong', 'Tura', 'Jowai', 'Byrnihat'],
            ],
            'Manipur' => [
                'code' => 'MN',
                'cities' => ['Imphal', 'Thoubal', 'Bishnupur'],
            ],
            'Nagaland' => [
                'code' => 'NL',
                'cities' => ['Kohima', 'Dimapur', 'Mokokchung'],
            ],
            'Arunachal Pradesh' => [
                'code' => 'AR',
                'cities' => ['Itanagar', 'Naharlagun', 'Pasighat'],
            ],
            'Mizoram' => [
                'code' => 'MZ',
                'cities' => ['Aizawl', 'Lunglei', 'Champhai'],
            ],
            'Sikkim' => [
                'code' => 'SK',
                'cities' => ['Gangtok', 'Namchi', 'Rangpo'],
            ],
            'Ladakh' => [
                'code' => 'LA',
                'cities' => ['Leh', 'Kargil'],
            ],
            'Andaman and Nicobar Islands' => [
                'code' => 'AN',
                'cities' => ['Port Blair'],
            ],
            'Lakshadweep' => [
                'code' => 'LD',
                'cities' => ['Kavaratti'],
            ],
        ];

        foreach ($statesData as $stateName => $sData) {
            $state = State::firstOrCreate(
                ['country_id' => $india->id, 'name' => $stateName],
                ['code' => $sData['code']]
            );

            foreach ($sData['cities'] as $cityName) {
                City::firstOrCreate([
                    'state_id' => $state->id,
                    'name' => $cityName,
                ]);
            }
        }
    }
}
