<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SalesReport;
use App\Models\User;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SalesReportController extends Controller
{
    /**
     * List sales reports
     */
    public function index(Request $request): JsonResponse
    {
        $query = SalesReport::with(['salesPerson', 'client', 'order']);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_SALES_PERSON) {
            $query->where('sales_person_id', auth()->id());
        } elseif (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('client_id', auth()->id());
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->whereDate('visit_date', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('visit_date', '<=', $request->date_to);
        }

        // Filter by sales person
        if ($request->has('sales_person_id')) {
            $query->where('sales_person_id', $request->sales_person_id);
        }

        // Filter by client
        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        // Filter by order value range
        if ($request->has('min_order_value')) {
            $query->where('order_value', '>=', $request->min_order_value);
        }
        if ($request->has('max_order_value')) {
            $query->where('order_value', '<=', $request->max_order_value);
        }

        $reports = $query->orderBy('visit_date', 'desc')
                        ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $reports
        ]);
    }

    /**
     * Create sales report
     */
    public function store(Request $request): JsonResponse
    {
        // Only sales persons can create sales reports
        if (auth()->user()->role !== User::ROLE_SALES_PERSON) {
            return response()->json([
                'success' => false,
                'message' => 'Only sales persons can create sales reports'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'visit_date' => 'required|date',
            'client_id' => 'required|exists:users,id',
            'order_id' => 'nullable|exists:orders,id',
            'order_value' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string|max:1000',
            'visit_duration' => 'nullable|integer|min:1',
            'visit_purpose' => 'nullable|string|max:255',
            'client_feedback' => 'nullable|string|max:1000',
            'follow_up_required' => 'boolean',
            'follow_up_date' => 'nullable|date|after:visit_date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $report = SalesReport::create([
            'sales_person_id' => auth()->id(),
            'visit_date' => $request->visit_date,
            'client_id' => $request->client_id,
            'order_id' => $request->order_id,
            'order_value' => $request->order_value ?? 0,
            'remarks' => $request->remarks,
            'visit_duration' => $request->visit_duration,
            'visit_purpose' => $request->visit_purpose,
            'client_feedback' => $request->client_feedback,
            'follow_up_required' => $request->get('follow_up_required', false),
            'follow_up_date' => $request->follow_up_date,
        ]);

        $report->load(['salesPerson', 'client', 'order']);

        return response()->json([
            'success' => true,
            'message' => 'Sales report created successfully',
            'data' => $report
        ], 201);
    }

    /**
     * Get sales report details
     */
    public function show(SalesReport $salesReport): JsonResponse
    {
        // Check if user can view this report
        if (auth()->user()->role === User::ROLE_SALES_PERSON && $salesReport->sales_person_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this report'
            ], 403);
        }

        if (auth()->user()->role === User::ROLE_CLIENT && $salesReport->client_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this report'
            ], 403);
        }

        $salesReport->load(['salesPerson', 'client', 'order']);

        return response()->json([
            'success' => true,
            'data' => $salesReport
        ]);
    }

    /**
     * Update sales report
     */
    public function update(Request $request, SalesReport $salesReport): JsonResponse
    {
        // Only sales person who created the report can update it
        if ($salesReport->sales_person_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update this report'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'visit_date' => 'sometimes|required|date',
            'client_id' => 'sometimes|required|exists:users,id',
            'order_id' => 'nullable|exists:orders,id',
            'order_value' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string|max:1000',
            'visit_duration' => 'nullable|integer|min:1',
            'visit_purpose' => 'nullable|string|max:255',
            'client_feedback' => 'nullable|string|max:1000',
            'follow_up_required' => 'boolean',
            'follow_up_date' => 'nullable|date|after:visit_date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $salesReport->update($request->all());
        $salesReport->load(['salesPerson', 'client', 'order']);

        return response()->json([
            'success' => true,
            'message' => 'Sales report updated successfully',
            'data' => $salesReport
        ]);
    }

    /**
     * Delete sales report
     */
    public function destroy(SalesReport $salesReport): JsonResponse
    {
        // Only sales person who created the report can delete it
        if ($salesReport->sales_person_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete this report'
            ], 403);
        }

        $salesReport->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sales report deleted successfully'
        ]);
    }

    /**
     * Upload visit photo
     */
    public function uploadPhoto(Request $request, SalesReport $salesReport): JsonResponse
    {
        // Only sales person who created the report can upload photo
        if ($salesReport->sales_person_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to upload photo for this report'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'visit_photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120', // 5MB max
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        // Store the photo
        $file = $request->file('visit_photo');
        $fileName = 'visit_' . $salesReport->id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $filePath = $file->storeAs('visit_photos', $fileName, 'public');

        $salesReport->update(['visit_photo' => $filePath]);

        return response()->json([
            'success' => true,
            'message' => 'Visit photo uploaded successfully',
            'data' => [
                'id' => $salesReport->id,
                'visit_photo' => $salesReport->visit_photo,
            ]
        ]);
    }

    /**
     * Get visit photo
     */
    public function getPhoto(SalesReport $salesReport): JsonResponse
    {
        // Check if user can view this photo
        if (auth()->user()->role === User::ROLE_SALES_PERSON && $salesReport->sales_person_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this photo'
            ], 403);
        }

        if (auth()->user()->role === User::ROLE_CLIENT && $salesReport->client_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this photo'
            ], 403);
        }

        if (!$salesReport->visit_photo || !Storage::disk('public')->exists($salesReport->visit_photo)) {
            return response()->json([
                'success' => false,
                'message' => 'Photo not found'
            ], 404);
        }

        return response()->file(Storage::disk('public')->path($salesReport->visit_photo));
    }

    /**
     * Get reports by date
     */
    public function getByDate(Request $request, string $date): JsonResponse
    {
        $query = SalesReport::with(['salesPerson', 'client', 'order'])
                           ->whereDate('visit_date', $date);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_SALES_PERSON) {
            $query->where('sales_person_id', auth()->id());
        } elseif (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('client_id', auth()->id());
        }

        $reports = $query->orderBy('created_at', 'desc')
                        ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $reports
        ]);
    }

    /**
     * Get reports by client
     */
    public function getByClient(Request $request, int $clientId): JsonResponse
    {
        $query = SalesReport::with(['salesPerson', 'client', 'order'])
                           ->where('client_id', $clientId);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_SALES_PERSON) {
            $query->where('sales_person_id', auth()->id());
        } elseif (auth()->user()->role === User::ROLE_CLIENT && $clientId !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this client\'s reports'
            ], 403);
        }

        $reports = $query->orderBy('visit_date', 'desc')
                        ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $reports
        ]);
    }

    /**
     * Get reports by salesperson
     */
    public function getBySalesperson(Request $request, int $userId): JsonResponse
    {
        $query = SalesReport::with(['salesPerson', 'client', 'order'])
                           ->where('sales_person_id', $userId);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_SALES_PERSON && $userId !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view other salespersons\' reports'
            ], 403);
        }

        $reports = $query->orderBy('visit_date', 'desc')
                        ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $reports
        ]);
    }

    /**
     * Get sales analytics
     */
    public function getAnalytics(Request $request): JsonResponse
    {
        $query = SalesReport::query();

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_SALES_PERSON) {
            $query->where('sales_person_id', auth()->id());
        }

        // Filter by date range
        if ($request->has('date_from') && $request->has('date_to')) {
            $query->whereBetween('visit_date', [$request->date_from, $request->date_to]);
        } else {
            // Default to current month
            $query->whereMonth('visit_date', now()->month)
                  ->whereYear('visit_date', now()->year);
        }

        $reports = $query->get();

        $analytics = [
            'total_visits' => $reports->count(),
            'total_order_value' => $reports->sum('order_value'),
            'average_order_value' => $reports->where('order_value', '>', 0)->avg('order_value'),
            'visits_with_orders' => $reports->where('order_value', '>', 0)->count(),
            'follow_up_required' => $reports->where('follow_up_required', true)->count(),
            'overdue_follow_ups' => $reports->where('follow_up_required', true)
                                          ->where('follow_up_date', '<', now())
                                          ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $analytics
        ]);
    }

    /**
     * Get sales summary
     */
    public function getSummary(Request $request): JsonResponse
    {
        $query = SalesReport::query();

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_SALES_PERSON) {
            $query->where('sales_person_id', auth()->id());
        }

        // Filter by date range if provided
        if ($request->has('date_from') && $request->has('date_to')) {
            $query->whereBetween('visit_date', [$request->date_from, $request->date_to]);
        } else {
            // Default to current month
            $query->whereMonth('visit_date', now()->month)
                  ->whereYear('visit_date', now()->year);
        }

        $reports = $query->get();

        $summary = [
            'total_visits' => $reports->count(),
            'total_order_value' => $reports->sum('order_value'),
            'average_order_value' => $reports->where('order_value', '>', 0)->avg('order_value'),
            'visits_with_orders' => $reports->where('order_value', '>', 0)->count(),
            'follow_up_required' => $reports->where('follow_up_required', true)->count(),
            'overdue_follow_ups' => $reports->where('follow_up_required', true)
                                          ->where('follow_up_date', '<', now())
                                          ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }

    /**
     * Get top clients
     */
    public function getTopClients(Request $request): JsonResponse
    {
        $query = SalesReport::query();

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_SALES_PERSON) {
            $query->where('sales_person_id', auth()->id());
        }

        // Filter by date range if provided
        if ($request->has('date_from') && $request->has('date_to')) {
            $query->whereBetween('visit_date', [$request->date_from, $request->date_to]);
        } else {
            // Default to current month
            $query->whereMonth('visit_date', now()->month)
                  ->whereYear('visit_date', now()->year);
        }

        $topClients = $query->with('client')
                           ->get()
                           ->groupBy('client_id')
                           ->map(function ($reports) {
                               $client = $reports->first()->client;
                               return [
                                   'client_id' => $client->id,
                                   'client_name' => $client->name,
                                   'total_visits' => $reports->count(),
                                   'total_order_value' => $reports->sum('order_value'),
                                   'average_order_value' => $reports->where('order_value', '>', 0)->avg('order_value'),
                               ];
                           })
                           ->sortByDesc('total_order_value')
                           ->take($request->get('limit', 10))
                           ->values();

        return response()->json([
            'success' => true,
            'data' => $topClients
        ]);
    }

    /**
     * Get salesperson performance
     */
    public function getPerformance(Request $request): JsonResponse
    {
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can view performance data'
            ], 403);
        }

        $query = SalesReport::with('salesPerson');

        // Filter by date range if provided
        if ($request->has('date_from') && $request->has('date_to')) {
            $query->whereBetween('visit_date', [$request->date_from, $request->date_to]);
        } else {
            // Default to current month
            $query->whereMonth('visit_date', now()->month)
                  ->whereYear('visit_date', now()->year);
        }

        $performance = $query->get()
                            ->groupBy('sales_person_id')
                            ->map(function ($reports) {
                                $salesPerson = $reports->first()->salesPerson;
                                return [
                                    'sales_person_id' => $salesPerson->id,
                                    'sales_person_name' => $salesPerson->name,
                                    'total_visits' => $reports->count(),
                                    'total_order_value' => $reports->sum('order_value'),
                                    'average_order_value' => $reports->where('order_value', '>', 0)->avg('order_value'),
                                    'visits_with_orders' => $reports->where('order_value', '>', 0)->count(),
                                ];
                            })
                            ->sortByDesc('total_order_value')
                            ->values();

        return response()->json([
            'success' => true,
            'data' => $performance
        ]);
    }
}
