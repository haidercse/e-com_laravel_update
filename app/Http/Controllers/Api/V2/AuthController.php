<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Controllers\OTPVerificationController;
use App\Models\Customer;
use App\Models\User;
use App\Notifications\AppEmailVerificationNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function signup(Request $request)
    {
        $registerBy = $request->input('register_by');
        $identifierMaxLength = $registerBy === 'phone' ? 20 : 255;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'register_by' => 'required|in:email,phone',
            'email_or_phone' => [
                'required',
                'string',
                'max:' . $identifierMaxLength,
                $registerBy === 'email' ? 'email' : 'string',
                Rule::unique('users', $registerBy === 'email' ? 'email' : 'phone'),
            ],
            'password' => 'required|string|min:6',
        ]);

        $user = DB::transaction(function () use ($validated) {
            $userData = [
                'name' => $validated['name'],
                'password' => Hash::make($validated['password']),
                'user_type' => 'customer',
                'email_verified_at' => now(),
            ];
            $userData[$validated['register_by']] = $validated['email_or_phone'];

            $user = User::create($userData);
            Customer::create(['user_id' => $user->id]);

            return $user;
        });

        return $this->loginSuccess($user, translate('Registration successful.'));
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
            'user_type' => 'sometimes|string',
        ]);

        $userTypes = ($validated['user_type'] ?? null) === 'delivery_boy'
            ? ['delivery_boy']
            : ['customer', 'seller'];

        $user = User::whereIn('user_type', $userTypes)
            ->where(function ($query) use ($validated) {
                $query->where('email', $validated['email'])
                    ->orWhere('phone', $validated['email']);
            })
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'result' => false,
                'message' => translate('Invalid email/phone or password.'),
                'user' => null,
            ], 401);
        }

        return $this->loginSuccess($user);
    }

    public function socialLogin(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'provider' => 'required|string|max:255',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user) {
            $user = DB::transaction(function () use ($validated) {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'provider_id' => $validated['provider'],
                    'user_type' => 'customer',
                    'email_verified_at' => now(),
                ]);
                Customer::create(['user_id' => $user->id]);

                return $user;
            });
        }

        return $this->loginSuccess($user);
    }

    public function resendCode(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'verify_by' => 'required|in:email,phone',
        ]);
        $user = User::find($validated['user_id']);

        if (!$user) {
            return response()->json([
                'result' => false,
                'message' => translate('User not found'),
            ], 404);
        }

        $user->verification_code = random_int(100000, 999999);
        $user->save();

        try {
            if ($validated['verify_by'] === 'email') {
                $user->notify(new AppEmailVerificationNotification());
            } else {
                (new OTPVerificationController())->send_code($user);
            }
        } catch (\Exception $exception) {
            \Log::error('Verification code delivery failed: ' . $exception->getMessage());

            return response()->json([
                'result' => false,
                'message' => translate('Unable to send the verification code. Please check the mail or SMS settings and try again.'),
            ], 503);
        }

        return response()->json([
            'result' => true,
            'message' => translate('Verification code is sent again'),
        ]);
    }

    public function confirmCode(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'verification_code' => 'required|digits:6',
        ]);
        $user = User::find($validated['user_id']);

        if (!$user) {
            return response()->json([
                'result' => false,
                'message' => translate('User not found'),
            ], 404);
        }

        if ($user->verification_code != $validated['verification_code']) {
            return response()->json([
                'result' => false,
                'message' => translate('Code does not match, you can request for resending the code'),
            ], 422);
        }

        $user->email_verified_at = now();
        $user->verification_code = null;
        $user->save();

        return response()->json([
            'result' => true,
            'message' => translate('Your account is now verified.'),
        ]);
    }

    public function user(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(null, 401);
        }

        return response()->json([
            'id' => $user->id,
            'type' => $user->user_type,
            'user_type' => $user->user_type,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'avatar_original' => api_asset($user->avatar_original),
            'phone' => $user->phone,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'result' => true,
            'message' => translate('Successfully logged out'),
        ]);
    }

    protected function loginSuccess(User $user, $message = null)
    {
        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'result' => true,
            'message' => $message ?: translate('Successfully logged in'),
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_at' => null,
            'user_id' => $user->id,
            'user' => [
                'id' => $user->id,
                'type' => $user->user_type,
                'user_type' => $user->user_type,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'avatar_original' => api_asset($user->avatar_original),
                'phone' => $user->phone,
            ],
        ]);
    }
}
