<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ModuleAccess;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ModuleAccessController extends Controller
{
    /**
     * List available modules
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ModuleAccess::getModules()
        ]);
    }

    /**
     * Get available permissions
     */
    public function getPermissions(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ModuleAccess::getPermissions()
        ]);
    }

    /**
     * Get user's module access
     */
    public function getUserAccess(User $user): JsonResponse
    {
        // Check if user can view this user's access
        if (auth()->user()->role !== User::ROLE_ADMIN && $user->id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this user\'s module access'
            ], 403);
        }

        $moduleAccess = ModuleAccess::where('user_id', $user->id)
                                   ->where('is_active', true)
                                   ->get()
                                   ->keyBy('module_name');

        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'module_access' => $user->module_access,
                'detailed_access' => $moduleAccess,
            ]
        ]);
    }

    /**
     * Update user's module access
     */
    public function updateUserAccess(Request $request, User $user): JsonResponse
    {
        // Only admin can update module access
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can update module access'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'module_access' => 'required|array',
            'module_access.*' => 'string|in:' . implode(',', array_keys(ModuleAccess::getModules())),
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
                'user_id' => $user->id,
                'module_access' => $user->module_access,
            ]
        ]);
    }

    /**
     * Assign module access to user
     */
    public function assignAccess(Request $request): JsonResponse
    {
        // Only admin can assign module access
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can assign module access'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'module_name' => 'required|string|in:' . implode(',', array_keys(ModuleAccess::getModules())),
            'permissions' => 'required|array',
            'permissions.*' => 'string|in:' . implode(',', array_keys(ModuleAccess::getPermissions())),
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $moduleAccess = ModuleAccess::updateOrCreate(
            [
                'user_id' => $request->user_id,
                'module_name' => $request->module_name,
            ],
            [
                'permissions' => $request->permissions,
                'is_active' => $request->get('is_active', true),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Module access assigned successfully',
            'data' => $moduleAccess
        ], 201);
    }

    /**
     * Revoke module access from user
     */
    public function revokeAccess(Request $request): JsonResponse
    {
        // Only admin can revoke module access
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can revoke module access'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'module_name' => 'required|string|in:' . implode(',', array_keys(ModuleAccess::getModules())),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $moduleAccess = ModuleAccess::where('user_id', $request->user_id)
                                   ->where('module_name', $request->module_name)
                                   ->first();

        if (!$moduleAccess) {
            return response()->json([
                'success' => false,
                'message' => 'Module access not found'
            ], 404);
        }

        $moduleAccess->delete();

        return response()->json([
            'success' => true,
            'message' => 'Module access revoked successfully'
        ]);
    }

    /**
     * Get user's accessible modules
     */
    public function getAccessibleModules(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $accessibleModules = [];
        $userModules = $user->module_access ?? [];

        foreach (ModuleAccess::getModules() as $moduleKey => $moduleName) {
            if (in_array($moduleKey, $userModules)) {
                $moduleAccess = ModuleAccess::where('user_id', $user->id)
                                           ->where('module_name', $moduleKey)
                                           ->where('is_active', true)
                                           ->first();

                $accessibleModules[] = [
                    'module' => $moduleKey,
                    'name' => $moduleName,
                    'permissions' => $moduleAccess ? $moduleAccess->permissions : [],
                    'is_active' => $moduleAccess ? $moduleAccess->is_active : true,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => $accessibleModules
        ]);
    }

    /**
     * Check if user has specific module access
     */
    public function checkModuleAccess(Request $request, string $module): JsonResponse
    {
        $user = $request->user();
        
        if (!in_array($module, array_keys(ModuleAccess::getModules()))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid module'
            ], 400);
        }

        $hasAccess = $user->hasModuleAccess($module);
        
        $moduleAccess = ModuleAccess::where('user_id', $user->id)
                                   ->where('module_name', $module)
                                   ->where('is_active', true)
                                   ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'module' => $module,
                'has_access' => $hasAccess,
                'permissions' => $moduleAccess ? $moduleAccess->permissions : [],
                'is_active' => $moduleAccess ? $moduleAccess->is_active : false,
            ]
        ]);
    }

    /**
     * Check if user has specific permission for module
     */
    public function checkPermission(Request $request, string $module, string $permission): JsonResponse
    {
        $user = $request->user();
        
        if (!in_array($module, array_keys(ModuleAccess::getModules()))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid module'
            ], 400);
        }

        if (!in_array($permission, array_keys(ModuleAccess::getPermissions()))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid permission'
            ], 400);
        }

        $moduleAccess = ModuleAccess::where('user_id', $user->id)
                                   ->where('module_name', $module)
                                   ->where('is_active', true)
                                   ->first();

        $hasPermission = $moduleAccess && $moduleAccess->hasPermission($permission);

        return response()->json([
            'success' => true,
            'data' => [
                'module' => $module,
                'permission' => $permission,
                'has_permission' => $hasPermission,
            ]
        ]);
    }

    /**
     * Get all users with module access
     */
    public function getUsersWithAccess(Request $request, string $module): JsonResponse
    {
        // Only admin can view this information
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can view users with module access'
            ], 403);
        }

        if (!in_array($module, array_keys(ModuleAccess::getModules()))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid module'
            ], 400);
        }

        $users = User::whereJsonContains('module_access', $module)
                    ->with(['moduleAccess' => function($query) use ($module) {
                        $query->where('module_name', $module);
                    }])
                    ->get()
                    ->map(function($user) use ($module) {
                        $moduleAccess = $user->moduleAccess->first();
                        return [
                            'id' => $user->id,
                            'name' => $user->name,
                            'email' => $user->email,
                            'role' => $user->role,
                            'permissions' => $moduleAccess ? $moduleAccess->permissions : [],
                            'is_active' => $moduleAccess ? $moduleAccess->is_active : true,
                        ];
                    });

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }
}
