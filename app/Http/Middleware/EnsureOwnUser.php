<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Many v2 API routes take the acting user's id from the URL or request body
 * (user_id, delivery_boy_id). This rejects requests where that id is not the
 * authenticated user, so one customer cannot read or change another's data.
 *
 * Usage: ->middleware(['auth:sanctum', 'own_user'])          checks body ids only
 *        ->middleware(['auth:sanctum', 'own_user:user_id'])  also checks route param {user_id}
 */
class EnsureOwnUser
{
    private const BODY_KEYS = ['user_id', 'delivery_boy_id'];

    public function handle(Request $request, Closure $next, ...$routeParams)
    {
        $user = $request->user();

        if (!$user) {
            return $this->deny(401, 'Unauthenticated');
        }

        if (in_array($user->user_type, ['admin', 'staff'])) {
            return $next($request);
        }

        foreach ($routeParams as $param) {
            $value = $request->route($param);
            if ($value !== null && (string) $value !== (string) $user->id) {
                return $this->deny(403, 'You can only access your own account');
            }
        }

        foreach (self::BODY_KEYS as $key) {
            if ($request->filled($key) && (string) $request->input($key) !== (string) $user->id) {
                return $this->deny(403, 'You can only access your own account');
            }
        }

        return $next($request);
    }

    private function deny($status, $message)
    {
        return response()->json([
            'result' => false,
            'success' => false,
            'status' => $status,
            'message' => translate($message),
        ], $status);
    }
}
