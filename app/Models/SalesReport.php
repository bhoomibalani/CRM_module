<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesReport extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'sales_person_id',
        'visit_date',
        'client_id',
        'order_id',
        'visit_photo',
        'order_value',
        'remarks',
        'visit_duration',
        'visit_purpose',
        'client_feedback',
        'follow_up_required',
        'follow_up_date',
    ];

    /**
     * Get the sales person that owns the report.
     */
    public function salesPerson()
    {
        return $this->belongsTo(User::class, 'sales_person_id');
    }

    /**
     * Get the client that was visited.
     */
    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /**
     * Get the order associated with the visit.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Scope to filter reports by sales person
     */
    public function scopeBySalesPerson($query, $salesPersonId)
    {
        return $query->where('sales_person_id', $salesPersonId);
    }

    /**
     * Scope to filter reports by client
     */
    public function scopeByClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    /**
     * Scope to filter reports by date
     */
    public function scopeByDate($query, $date)
    {
        return $query->whereDate('visit_date', $date);
    }

    /**
     * Scope to filter reports by date range
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('visit_date', [$startDate, $endDate]);
    }

    /**
     * Scope to filter reports with orders
     */
    public function scopeWithOrders($query)
    {
        return $query->whereNotNull('order_id');
    }

    /**
     * Scope to filter reports requiring follow-up
     */
    public function scopeRequiringFollowUp($query)
    {
        return $query->where('follow_up_required', true);
    }

    /**
     * Scope to filter reports by order value range
     */
    public function scopeByOrderValueRange($query, $minValue, $maxValue)
    {
        return $query->whereBetween('order_value', [$minValue, $maxValue]);
    }

    /**
     * Get total order value for a sales person in a period
     */
    public function scopeTotalOrderValue($query, $salesPersonId, $startDate = null, $endDate = null)
    {
        $query = $query->where('sales_person_id', $salesPersonId);
        
        if ($startDate && $endDate) {
            $query->whereBetween('visit_date', [$startDate, $endDate]);
        }
        
        return $query->sum('order_value');
    }

    /**
     * Get total visits for a sales person in a period
     */
    public function scopeTotalVisits($query, $salesPersonId, $startDate = null, $endDate = null)
    {
        $query = $query->where('sales_person_id', $salesPersonId);
        
        if ($startDate && $endDate) {
            $query->whereBetween('visit_date', [$startDate, $endDate]);
        }
        
        return $query->count();
    }

    /**
     * Get average order value for a sales person
     */
    public function scopeAverageOrderValue($query, $salesPersonId, $startDate = null, $endDate = null)
    {
        $query = $query->where('sales_person_id', $salesPersonId);
        
        if ($startDate && $endDate) {
            $query->whereBetween('visit_date', [$startDate, $endDate]);
        }
        
        return $query->avg('order_value');
    }

    /**
     * Get formatted order value
     */
    public function getFormattedOrderValueAttribute()
    {
        return '₹' . number_format($this->order_value, 2);
    }

    /**
     * Check if follow-up is overdue
     */
    public function isFollowUpOverdue()
    {
        return $this->follow_up_required && 
               $this->follow_up_date && 
               $this->follow_up_date < now();
    }

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'order_value' => 'decimal:2',
            'follow_up_required' => 'boolean',
            'follow_up_date' => 'date',
        ];
    }
}
