<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        abort(403, 'Direktori pengguna individual tidak tersedia untuk Admin platform.');
    }

    public function store(): JsonResponse
    {
        abort(403, 'Akun hanya dapat dibuat melalui registrasi mahasiswa atau seeder SUPER_ADMIN.');
    }

    public function show(User $user): JsonResponse
    {
        abort(403, 'Data pengguna individual tidak tersedia untuk Admin platform.');
    }

    public function update(User $user): JsonResponse
    {
        abort(403, 'Pengelolaan akun individual tidak tersedia untuk Admin platform.');
    }

    public function updateRoles(User $user): JsonResponse
    {
        abort(403, 'Perubahan role individual tidak tersedia untuk Admin platform.');
    }

    public function destroy(User $user): Response
    {
        abort(403, 'Penghapusan akun individual tidak tersedia untuk Admin platform.');
    }
}
