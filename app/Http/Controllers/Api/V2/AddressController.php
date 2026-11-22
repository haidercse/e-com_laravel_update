<?php

namespace App\Http\Controllers\Api\V2;

use App\Models\City;
use App\Models\Country;
use App\Http\Resources\V2\AddressCollection;
use App\Models\Address;
use App\Http\Resources\V2\CitiesCollection;
use App\Http\Resources\V2\StatesCollection;
use App\Http\Resources\V2\CountriesCollection;
use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\State;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AddressController extends Controller
{
    public function addresses($id)
    {
        return new AddressCollection(Address::where('user_id', $id)->get());
    }

    public function createShippingAddress(Request $request)
    {
        $request->merge([
            'country_name' => is_string($request->input('country_name'))
                ? trim($request->input('country_name'))
                : $request->input('country_name'),
        ]);
        $validated = $request->validate([
            'country_name' => 'required|string|max:100',
            'address' => 'required|string|max:255',
            'state_id' => 'required|integer|exists:states,id',
            'city_id' => 'required|integer|exists:cities,id',
            'postal_code' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $country = Country::where('status', 1)
                ->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower($validated['country_name'])])
                ->orderBy('id')
                ->first();

            if (!$country) {
                throw ValidationException::withMessages([
                    'country_name' => translate('Choose an existing country with configured states and cities.'),
                ]);
            }

            $stateBelongsToCountry = State::where('id', $validated['state_id'])
                ->where('country_id', $country->id)
                ->where('status', 1)
                ->exists();
            if (!$stateBelongsToCountry) {
                throw ValidationException::withMessages([
                    'state_id' => translate('The selected state does not belong to this country.'),
                ]);
            }

            $cityBelongsToState = City::where('id', $validated['city_id'])
                ->where('state_id', $validated['state_id'])
                ->where('status', 1)
                ->exists();
            if (!$cityBelongsToState) {
                throw ValidationException::withMessages([
                    'city_id' => translate('The selected city does not belong to this state.'),
                ]);
            }

            $address = new Address;
            $address->user_id = $request->user()->id;
            $address->address = $validated['address'];
            $address->country_id = $country->id;
            $address->state_id = $validated['state_id'];
            $address->city_id = $validated['city_id'];
            $address->postal_code = $validated['postal_code'] ?? null;
            $address->phone = $validated['phone'] ?? null;
            $address->latitude = $validated['latitude'] ?? null;
            $address->longitude = $validated['longitude'] ?? null;
            $address->save();
        });

        return response()->json([
            'result' => true,
            'message' => translate('Shipping information has been added successfully')
        ]);
    }

    public function updateShippingAddress(Request $request)
    {
        $address = Address::where('id', $request->id)->where('user_id', auth()->id())->first();
        if (!$address) {
            return $this->notFound('Address not found');
        }
        $address->address = $request->address;
        $address->country_id = $request->country_id;
        $address->state_id = $request->state_id;
        $address->city_id = $request->city_id;
        $address->postal_code = $request->postal_code;
        $address->phone = $request->phone;
        $address->save();

        return response()->json([
            'result' => true,
            'message' => translate('Shipping information has been updated successfully')
        ]);
    }

    public function updateShippingAddressLocation(Request $request)
    {
        $address = Address::where('id', $request->id)->where('user_id', auth()->id())->first();
        if (!$address) {
            return $this->notFound('Address not found');
        }
        $address->latitude = $request->latitude;
        $address->longitude = $request->longitude;
        $address->save();

        return response()->json([
            'result' => true,
            'message' => translate('Shipping location in map updated successfully')
        ]);
    }


    public function deleteShippingAddress($id)
    {
        $address = Address::where('id', $id)->where('user_id', auth()->id())->first();
        if (!$address) {
            return $this->notFound('Address not found');
        }
        $address->delete();
        return response()->json([
            'result' => true,
            'message' => translate('Shipping information has been deleted')
        ]);
    }

    public function makeShippingAddressDefault(Request $request)
    {
        $address = Address::where('id', $request->id)->where('user_id', auth()->id())->first();
        if (!$address) {
            return $this->notFound('Address not found');
        }

        Address::where('user_id', auth()->id())->update(['set_default' => 0]); //make all user addressed non default first

        $address->set_default = 1;
        $address->save();
        return response()->json([
            'result' => true,
            'message' => translate('Default shipping information has been updated')
        ]);
    }

    public function updateAddressInCart(Request $request)
    {
        if (!Address::where('id', $request->address_id)->where('user_id', auth()->id())->exists()) {
            return $this->notFound('Address not found');
        }

        try {
            Cart::where('user_id', auth()->id())->update(['address_id' => $request->address_id]);

        } catch (\Exception $e) {
            return response()->json([
                'result' => false,
                'message' => translate('Could not save the address')
            ]);
        }
        return response()->json([
            'result' => true,
            'message' => translate('Address is saved')
        ]);


    }

    public function getCities()
    {
        return new CitiesCollection(City::where('status', 1)->get());
    }

    public function getStates()
    {
        return new StatesCollection(State::where('status', 1)->get());
    }

    public function getCountries(Request $request)
    {
        $country_query = Country::where('status', 1);
        if ($request->name != "" || $request->name != null) {
             $country_query->where('name', 'like', '%' . $request->name . '%');
        }
        $countries = $country_query->get();
        
        return new CountriesCollection($countries);
    }

    public function getCitiesByState($state_id,Request $request)
    {
        $city_query = City::where('status', 1)->where('state_id',$state_id);
        if ($request->name != "" || $request->name != null) {
             $city_query->where('name', 'like', '%' . $request->name . '%');
        }
        $cities = $city_query->get();
        return new CitiesCollection($cities);
    }

    public function getStatesByCountry($country_id,Request $request)
    {
        $state_query = State::where('status', 1)->where('country_id',$country_id);
        if ($request->name != "" || $request->name != null) {
            $state_query->where('name', 'like', '%' . $request->name . '%');
       }
        $states = $state_query->get();
        return new StatesCollection($states);
    }
}
