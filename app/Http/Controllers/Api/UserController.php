<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(protected UserService $users)
    {
    }

    /**
     * Pengguna yang sedang login, beserta role dan permission-nya.
     */
    public function me()
    {
        $user = auth()->user()->load(['roles', 'permissions']);

        return response()->json($user);
    }

    public function index(Request $request): JsonResponse
    {
        $users = $this->users->paginate([
            'search' => $request->query('search'),
            'role' => $request->query('role'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : null,
        ], min(max((int) $request->query('per_page', 15), 1), 100));

        return response()->json([
            'success' => true,
            'data' => UserResource::collection($users->items()),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        return $this->respond($this->find($id));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->users->create($request->validated());

        return $this->respond($user, 'User berhasil dibuat.', 201);
    }

    public function update(UpdateUserRequest $request, string $id): JsonResponse
    {
        $user = $this->users->update($this->find($id), $request->validated());

        return $this->respond($user, 'User berhasil diperbarui.');
    }

    public function updateRole(UpdateUserRoleRequest $request, string $id): JsonResponse
    {
        $user = $this->users->changeRole($this->find($id), $request->validated('role'));

        return $this->respond($user, 'Role user berhasil diubah.');
    }

    public function deactivate(string $id): JsonResponse
    {
        return $this->respond($this->users->deactivate($this->find($id)), 'User dinonaktifkan.');
    }

    public function activate(string $id): JsonResponse
    {
        return $this->respond($this->users->activate($this->find($id)), 'User diaktifkan.');
    }

    private function find(string $id): User
    {
        $user = $this->users->find($id);
        abort_if(! $user, 404, 'User tidak ditemukan.');

        return $user;
    }

    private function respond(User $user, ?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new UserResource($user),
            'message' => $message,
        ], $status);
    }
}
