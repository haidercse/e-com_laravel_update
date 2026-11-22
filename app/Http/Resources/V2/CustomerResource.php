<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray($request)
    {
        $user = $this->user;

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $user ? $user->name : null,
            'email' => $user ? $user->email : null,
            'avatar' => $user ? uploaded_asset($user->avatar_original) : null,
            'phone' => $user ? $user->phone : null,
        ];
    }

    public function with($request)
    {
        return [
            'success' => true,
            'status' => 200
        ];
    }
}
