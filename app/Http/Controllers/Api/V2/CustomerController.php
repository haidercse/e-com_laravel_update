<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\CustomerResource;
use App\Models\Customer;

class CustomerController extends Controller
{
    public function show($id)
    {
        $customer = Customer::with('user')->find($id);

        if (!$customer) {
            return response()->json([
                'data' => null,
                'success' => false,
                'status' => 404,
                'message' => translate('Customer not found')
            ], 404);
        }

        return new CustomerResource($customer);
    }
}
