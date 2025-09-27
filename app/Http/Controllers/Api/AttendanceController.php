<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    /**
     * List attendance records
     */
    public function index(Request $request): JsonResponse
    {
        $query = Attendance::with('user');

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT) {
            return response()->json([
                'success' => false,
                'message' => 'Clients cannot access attendance records'
            ], 403);
        }

        // Filter by user
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->whereDate('attendance_date', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('attendance_date', '<=', $request->date_to);
        }

        $attendance = $query->orderBy('attendance_date', 'desc')
                           ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $attendance
        ]);
    }

    /**
     * Create attendance record (Admin only)
     */
    public function store(Request $request): JsonResponse
    {
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can create attendance records'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'attendance_date' => 'required|date',
            'check_in_time' => 'nullable|date',
            'check_out_time' => 'nullable|date|after:check_in_time',
            'status' => ['required', 'string', Rule::in(array_keys(Attendance::getStatuses()))],
            'remarks' => 'nullable|string|max:500',
            'location' => 'nullable|string|max:255',
            'ip_address' => 'nullable|ip',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $attendance = Attendance::create($request->all());
        $attendance->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Attendance record created successfully',
            'data' => $attendance
        ], 201);
    }

    /**
     * Check in
     */


     //postman check route   => /api/attendance/check-in
    public function checkIn(Request $request): JsonResponse
    {
        // Only office staff and sales persons can check in
        if (!in_array(auth()->user()->role, [User::ROLE_OFFICE_STAFF, User::ROLE_SALES_PERSON])) {
            return response()->json([
                'success' => false,
                'message' => 'Only office staff and sales persons can check in'
            ], 403);
        }

        $today = now()->toDateString();
        
        // Check if already checked in today
        $existingAttendance = Attendance::where('user_id', auth()->id())
                                      ->whereDate('attendance_date', $today)
                                      ->first();

        if ($existingAttendance) {
            return response()->json([
                'success' => false,
                'message' => 'Already checked in today'
            ], 400);
        }

        $attendance = Attendance::create([
            'user_id' => auth()->id(),
            'attendance_date' => $today,
            'check_in_time' => now(),
            'status' => Attendance::STATUS_PRESENT,
        ]);

        $attendance->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Checked in successfully',
            'data' => $attendance
        ], 201);
    }

    /**
     * Check out
     */
    public function checkOut(Request $request): JsonResponse
    {
        // Only office staff and sales persons can check out
        if (!in_array(auth()->user()->role, [User::ROLE_OFFICE_STAFF, User::ROLE_SALES_PERSON])) {
            return response()->json([
                'success' => false,
                'message' => 'Only office staff and sales persons can check out'
            ], 403);
        }

        $today = now()->toDateString();
        
        // Find today's attendance record
        $attendance = Attendance::where('user_id', auth()->id())
                               ->whereDate('attendance_date', $today)
                               ->first();

        if (!$attendance) {
            return response()->json([
                'success' => false,
                'message' => 'No check-in record found for today'
            ], 400);
        }

        if ($attendance->check_out_time) {
            return response()->json([
                'success' => false,
                'message' => 'Already checked out today'
            ], 400);
        }

        $attendance->update([
            'check_out_time' => now(),
            'remarks' => $request->get('remarks'),
        ]);

        // Calculate total hours
        $attendance->calculateTotalHours();
        $attendance->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Checked out successfully',
            'data' => $attendance
        ]);
    }

    /**
     * Get today's attendance
     */
    public function getToday(Request $request): JsonResponse
    {
        $today = now()->toDateString();
        
        $attendance = Attendance::where('user_id', auth()->id())
                               ->whereDate('attendance_date', $today)
                               ->first();

        if (!$attendance) {
            return response()->json([
                'success' => true,
                'data' => null,
                'message' => 'No attendance record for today'
            ]);
        }

        $attendance->load('user');

        return response()->json([
            'success' => true,
            'data' => $attendance
        ]);
    }

    /**
     * Get attendance by date
     */
    public function getByDate(Request $request, string $date): JsonResponse
    {
        $query = Attendance::with('user')->whereDate('attendance_date', $date);

        // Apply role-based filtering
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            $query->where('user_id', auth()->id());
        }

        $attendance = $query->orderBy('created_at', 'desc')
                           ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $attendance
        ]);
    }

    /**
     * Get attendance by date range
     */
    public function getByDateRange(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $query = Attendance::with('user')
                          ->whereBetween('attendance_date', [$request->date_from, $request->date_to]);

        // Apply role-based filtering
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            $query->where('user_id', auth()->id());
        }

        $attendance = $query->orderBy('attendance_date', 'desc')
                           ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $attendance
        ]);
    }

    /**
     * Get attendance by status
     */
    public function getByStatus(Request $request, string $status): JsonResponse
    {
        if (!in_array($status, array_keys(Attendance::getStatuses()))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid status'
            ], 400);
        }

        $query = Attendance::with('user')->where('status', $status);

        // Apply role-based filtering
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            $query->where('user_id', auth()->id());
        }

        $attendance = $query->orderBy('attendance_date', 'desc')
                           ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $attendance
        ]);
    }

    /**
     * Get user's attendance (Admin only)
     */
    public function getByUser(Request $request, int $userId): JsonResponse
    {
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can view other users\' attendance'
            ], 403);
        }

        $attendance = Attendance::with('user')
                               ->where('user_id', $userId)
                               ->orderBy('attendance_date', 'desc')
                               ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $attendance
        ]);
    }

    /**
     * Get attendance details
     */
    public function show(Attendance $attendance): JsonResponse
    {
        // Check if user can view this attendance record
        if (auth()->user()->role !== User::ROLE_ADMIN && $attendance->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this attendance record'
            ], 403);
        }

        $attendance->load('user');

        return response()->json([
            'success' => true,
            'data' => $attendance
        ]);
    }

    /**
     * Update attendance record
     */
    public function update(Request $request, Attendance $attendance): JsonResponse
    {
        // Only admin can update attendance records
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can update attendance records'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'sometimes|required|exists:users,id',
            'attendance_date' => 'sometimes|required|date',
            'check_in_time' => 'nullable|date',
            'check_out_time' => 'nullable|date|after:check_in_time',
            'status' => ['sometimes', 'required', 'string', Rule::in(array_keys(Attendance::getStatuses()))],
            'remarks' => 'nullable|string|max:500',
            'location' => 'nullable|string|max:255',
            'ip_address' => 'nullable|ip',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $attendance->update($request->all());
        
        // Recalculate total hours if times are updated
        if ($request->has('check_in_time') || $request->has('check_out_time')) {
            $attendance->calculateTotalHours();
        }

        $attendance->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Attendance record updated successfully',
            'data' => $attendance
        ]);
    }

    /**
     * Delete attendance record
     */
    public function destroy(Attendance $attendance): JsonResponse
    {
        // Only admin can delete attendance records
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can delete attendance records'
            ], 403);
        }

        $attendance->delete();

        return response()->json([
            'success' => true,
            'message' => 'Attendance record deleted successfully'
        ]);
    }

    /**
     * Generate attendance report
     */
    public function generateReport(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'user_id' => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $query = Attendance::with('user')
                          ->whereBetween('attendance_date', [$request->date_from, $request->date_to]);

        // Apply role-based filtering
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            $query->where('user_id', auth()->id());
        } elseif ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $attendance = $query->orderBy('attendance_date', 'desc')->get();

        // Calculate summary statistics
        $summary = [
            'total_days' => $attendance->count(),
            'present_days' => $attendance->where('status', Attendance::STATUS_PRESENT)->count(),
            'absent_days' => $attendance->where('status', Attendance::STATUS_ABSENT)->count(),
            'late_days' => $attendance->where('status', Attendance::STATUS_LATE)->count(),
            'half_days' => $attendance->where('status', Attendance::STATUS_HALF_DAY)->count(),
            'leave_days' => $attendance->where('status', Attendance::STATUS_LEAVE)->count(),
            'total_hours' => $attendance->sum('total_hours'),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'attendance' => $attendance,
                'summary' => $summary,
            ]
        ]);
    }

    /**
     * Get attendance summary
     */
    public function getSummary(Request $request): JsonResponse
    {
        $query = Attendance::query();

        // Apply role-based filtering
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            $query->where('user_id', auth()->id());
        } elseif ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by date range if provided
        if ($request->has('date_from') && $request->has('date_to')) {
            $query->whereBetween('attendance_date', [$request->date_from, $request->date_to]);
        } else {
            // Default to current month
            $query->whereMonth('attendance_date', now()->month)
                  ->whereYear('attendance_date', now()->year);
        }

        $attendance = $query->get();

        $summary = [
            'total_days' => $attendance->count(),
            'present_days' => $attendance->where('status', Attendance::STATUS_PRESENT)->count(),
            'absent_days' => $attendance->where('status', Attendance::STATUS_ABSENT)->count(),
            'late_days' => $attendance->where('status', Attendance::STATUS_LATE)->count(),
            'half_days' => $attendance->where('status', Attendance::STATUS_HALF_DAY)->count(),
            'leave_days' => $attendance->where('status', Attendance::STATUS_LEAVE)->count(),
            'total_hours' => $attendance->sum('total_hours'),
            'average_hours_per_day' => $attendance->where('total_hours', '>', 0)->avg('total_hours'),
        ];

        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }
}
