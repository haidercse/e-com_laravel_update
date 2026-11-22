<?php

namespace App\Http\Controllers\Api\V2;

use App\Notifications\AppEmailVerificationNotification;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\PasswordReset;
use App\Notifications\PasswordResetRequest;
use Illuminate\Support\Str;
use App\Http\Controllers\OTPVerificationController;

use Illuminate\Support\Facades\Hash;

class PasswordResetController extends Controller
{
    public function forgetRequest(Request $request)
    {
        $validated = $request->validate([
            'send_code_by' => 'required|in:email,phone',
            'email_or_phone' => 'required|string',
        ]);

        if ($validated['send_code_by'] == 'email') {
            $user = User::where('email', $validated['email_or_phone'])->first();
        } else {
            $user = User::where('phone', $validated['email_or_phone'])->first();
        }

        if (!$user) {
            return response()->json([
                'result' => false,
                'message' => translate('User is not found')
            ], 404);
        }

        $user->verification_code = rand(100000, 999999);
        $user->save();
        try {
            if ($validated['send_code_by'] == 'phone') {
                $otpController = new OTPVerificationController();
                $otpController->send_code($user);
            } else {
                $user->notify(new AppEmailVerificationNotification());
            }
        } catch (\Exception $e) {
            \Log::error('Password reset code delivery failed: ' . $e->getMessage());

            return response()->json([
                'result' => false,
                'message' => translate('Unable to send the reset code. Please check the mail or SMS settings and try again.')
            ], 503);
        }

        return response()->json([
            'result' => true,
            'message' => translate('A code is sent')
        ], 200);
    }

    public function confirmReset(Request $request)
    {
        $validated = $request->validate([
            'email_or_phone' => 'required|string',
            'send_code_by' => 'required|in:email,phone',
            'verification_code' => 'required|digits:6',
            'password' => 'required|string|min:6',
        ]);

        $userQuery = User::where('verification_code', $validated['verification_code']);
        if ($validated['send_code_by'] == 'email') {
            $userQuery->where('email', $validated['email_or_phone']);
        } else {
            $userQuery->where('phone', $validated['email_or_phone']);
        }

        $user = $userQuery->first();

        if ($user != null) {
            $user->verification_code = null;
            $user->password = Hash::make($validated['password']);
            $user->save();
            return response()->json([
                'result' => true,
                'message' => translate('Your password is reset.Please login'),
            ], 200);
        } else {
            return response()->json([
                'result' => false,
                'message' => translate('No user is found'),
            ], 200);
        }
    }

    public function resendCode(Request $request)
    {
        $validated = $request->validate([
            'verify_by' => 'required|in:email,phone',
            'email_or_phone' => 'required|string',
        ]);

        if ($validated['verify_by'] == 'email') {
            $user = User::where('email', $validated['email_or_phone'])->first();
        } else {
            $user = User::where('phone', $validated['email_or_phone'])->first();
        }

        if (!$user) {
            return response()->json([
                'result' => false,
                'message' => translate('User is not found')
            ], 404);
        }

        $user->verification_code = rand(100000, 999999);
        $user->save();

        try {
            if ($validated['verify_by'] == 'email') {
                $user->notify(new AppEmailVerificationNotification());
            } else {
                $otpController = new OTPVerificationController();
                $otpController->send_code($user);
            }
        } catch (\Exception $e) {
            \Log::error('Password reset code delivery failed: ' . $e->getMessage());

            return response()->json([
                'result' => false,
                'message' => translate('Unable to send the reset code. Please check the mail or SMS settings and try again.')
            ], 503);
        }

        return response()->json([
            'result' => true,
            'message' => translate('A code is sent again'),
        ], 200);
    }
}
