<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'address',
        'is_active',
        'module_access',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'module_access' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * User roles
     */
    const ROLE_ADMIN = 'admin';
    const ROLE_SALES_PERSON = 'sales_person';
    const ROLE_OFFICE_STAFF = 'office_staff';
    const ROLE_CLIENT = 'client';

    /**
     * Check if user has specific role
     */
    public function hasRole($role)
    {
        return $this->role === $role;
    }

    /**
     * Check if user has access to specific module
     */
    public function hasModuleAccess($module)
    {
        return in_array($module, $this->module_access ?? []);
    }

    /**
     * Get user's orders
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get user's ledger requests
     */
    public function ledgerRequests()
    {
        return $this->hasMany(LedgerRequest::class);
    }

    /**
     * Get user's daily tasks
     */
    public function dailyTasks()
    {
        return $this->hasMany(DailyTask::class);
    }

    /**
     * Get user's attendance records
     */
    public function attendanceRecords()
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Get user's sales reports
     */
    public function salesReports()
    {
        return $this->hasMany(SalesReport::class);
    }
}
