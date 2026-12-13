<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('roles', 'emailChangeCode');

        return response()->json([
            'data' => new UserResource($user),
            'email_change' => $user->pending_email === null ? null : [
                'pending_email' => $user->pending_email,
                'expires_at' => $user->emailChangeCode?->expires_at?->toIso8601String(),
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['prohibited'],
            'current_password' => ['required_with:password', 'string'],
            'password' => ['sometimes', 'nullable', 'string', Password::defaults()],
        ]);

        $passwordChanged = isset($validated['password']);

        if ($passwordChanged && ! Hash::check($validated['current_password'] ?? '', $user->password)) {
            return response()->json([
                'message' => 'Password saat ini tidak sesuai.',
                'errors' => ['current_password' => ['Password saat ini tidak sesuai.']],
            ], 422);
        }

        DB::transaction(function () use ($request, $user, $validated, $passwordChanged): void {
            if (isset($validated['name'])) {
                $user->name = $validated['name'];
            }

            if ($passwordChanged) {
                $user->password = $validated['password'];
            }

            $user->save();

            if ($passwordChanged) {
                $user->tokens()->delete();

                if (config('session.driver') === 'database') {
                    $sessions = DB::connection(config('session.connection'))
                        ->table(config('session.table'))
                        ->where('user_id', $user->id);

                    if ($request->hasSession()) {
                        $sessions->where('id', '!=', $request->session()->getId());
                    }

                    $sessions->delete();
                }
            }
        });

        if ($passwordChanged && $request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'data' => new UserResource($user->load('roles')),
        ]);
    }
}
