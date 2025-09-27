<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModuleAccess extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'module_name',
        'permissions',
        'is_active',
    ];

    /**
     * Available modules
     */
    const MODULE_ORDER_MANAGEMENT = 'order_management';
    const MODULE_LEDGER_MANAGEMENT = 'ledger_management';
    const MODULE_TASK_MANAGEMENT = 'task_management';
    const MODULE_ATTENDANCE = 'attendance';
    const MODULE_SALES_REPORTING = 'sales_reporting';
    const MODULE_USER_MANAGEMENT = 'user_management';
    const MODULE_DASHBOARD = 'dashboard';

    /**
     * Available permissions
     */
    const PERMISSION_VIEW = 'view';
    const PERMISSION_CREATE = 'create';
    const PERMISSION_EDIT = 'edit';
    const PERMISSION_DELETE = 'delete';
    const PERMISSION_APPROVE = 'approve';
    const PERMISSION_EXPORT = 'export';

    /**
     * Get all available modules
     */
    public static function getModules()
    {
        return [
            self::MODULE_ORDER_MANAGEMENT => 'Order Management',
            self::MODULE_LEDGER_MANAGEMENT => 'Ledger Management',
            self::MODULE_TASK_MANAGEMENT => 'Task Management',
            self::MODULE_ATTENDANCE => 'Attendance',
            self::MODULE_SALES_REPORTING => 'Sales Reporting',
            self::MODULE_USER_MANAGEMENT => 'User Management',
            self::MODULE_DASHBOARD => 'Dashboard',
        ];
    }

    /**
     * Get all available permissions
     */
    public static function getPermissions()
    {
        return [
            self::PERMISSION_VIEW => 'View',
            self::PERMISSION_CREATE => 'Create',
            self::PERMISSION_EDIT => 'Edit',
            self::PERMISSION_DELETE => 'Delete',
            self::PERMISSION_APPROVE => 'Approve',
            self::PERMISSION_EXPORT => 'Export',
        ];
    }

    /**
     * Get the user that owns the module access.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to filter by module
     */
    public function scopeByModule($query, $module)
    {
        return $query->where('module_name', $module);
    }

    /**
     * Scope to filter active access
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Check if user has specific permission for module
     */
    public function hasPermission($permission)
    {
        $permissions = is_array($this->permissions) ? $this->permissions : json_decode($this->permissions, true);
        return in_array($permission, $permissions ?? []);
    }

    /**
     * Get formatted permissions
     */
    public function getFormattedPermissionsAttribute()
    {
        $permissions = is_array($this->permissions) ? $this->permissions : json_decode($this->permissions, true);
        $allPermissions = self::getPermissions();
        
        return array_map(function($permission) use ($allPermissions) {
            return $allPermissions[$permission] ?? $permission;
        }, $permissions ?? []);
    }

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
