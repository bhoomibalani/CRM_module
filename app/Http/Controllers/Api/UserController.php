<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * List all users (Admin only)
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $query = User::query();

        // Filter by role
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        // Filter by status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Search by name or email
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    /**
     * Create new user (Admin only)
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'role' => ['required', 'string', Rule::in([
                User::ROLE_ADMIN,
                User::ROLE_SALES_PERSON,
                User::ROLE_OFFICE_STAFF,
                User::ROLE_CLIENT
            ])],
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'module_access' => 'nullable|array',
            'module_access.*' => 'string',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'phone' => $request->phone,
            'address' => $request->address,
            'module_access' => $request->module_access ?? [],
            'is_active' => $request->get('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'phone' => $user->phone,
                'address' => $user->address,
                'module_access' => $user->module_access,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
            ]
        ], 201);
    }

    /**
     * Get user details
     */
    public function show(User $user): JsonResponse
    {
        $this->authorize('view', $user);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'phone' => $user->phone,
                'address' => $user->address,
                'module_access' => $user->module_access,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ]
        ]);
    }

    /**
     * Update user
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role' => ['sometimes', 'required', 'string', Rule::in([
                User::ROLE_ADMIN,
                User::ROLE_SALES_PERSON,
                User::ROLE_OFFICE_STAFF,
                User::ROLE_CLIENT
            ])],
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'module_access' => 'nullable|array',
            'module_access.*' => 'string',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user->update($request->only([
            'name', 'email', 'role', 'phone', 'address', 'module_access', 'is_active'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'phone' => $user->phone,
                'address' => $user->address,
                'module_access' => $user->module_access,
                'is_active' => $user->is_active,
                'updated_at' => $user->updated_at,
            ]
        ]);
    }

    /**
     * Delete user (Admin only)
     */
    public function destroy(User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        // Prevent admin from deleting themselves
        if ($user->id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot delete your own account'
            ], 400);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
    }

    /**
     * Get available roles
     */
    public function roles(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                ['value' => User::ROLE_ADMIN, 'label' => 'Admin'],
                ['value' => User::ROLE_SALES_PERSON, 'label' => 'Sales Person'],
                ['value' => User::ROLE_OFFICE_STAFF, 'label' => 'Office Staff'],
                ['value' => User::ROLE_CLIENT, 'label' => 'Client'],
            ]
        ]);
    }

    /**
     * Update user role (Admin only)
     */
    public function updateRole(Request $request, User $user): JsonResponse
    {
        $this->authorize('updateRole', $user);

        $validator = Validator::make($request->all(), [
            'role' => ['required', 'string', Rule::in([
                User::ROLE_ADMIN,
                User::ROLE_SALES_PERSON,
                User::ROLE_OFFICE_STAFF,
                User::ROLE_CLIENT
            ])]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user->update(['role' => $request->role]);

        return response()->json([
            'success' => true,
            'message' => 'User role updated successfully',
            'data' => [
                'id' => $user->id,
                'role' => $user->role,
            ]
        ]);
    }

    /**
     * Update user module access (Admin only)
     */
    public function updateModuleAccess(Request $request, User $user): JsonResponse
    {
        $this->authorize('updateModuleAccess', $user);

        $validator = Validator::make($request->all(), [
            'module_access' => 'required|array',
            'module_access.*' => 'string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user->update(['module_access' => $request->module_access]);

        return response()->json([
            'success' => true,
            'message' => 'Module access updated successfully',
            'data' => [
                'id' => $user->id,
                'module_access' => $user->module_access,
            ]
        ]);
    }

    /**
     * Get user module access
     */
    public function moduleAccess(User $user): JsonResponse
    {
        $this->authorize('view', $user);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'module_access' => $user->module_access,
            ]
        ]);
    }
}
