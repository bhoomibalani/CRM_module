<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LedgerRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class LedgerRequestController extends Controller
{
    /**
     * List ledger requests
     */
    public function index(Request $request): JsonResponse
    {
        $query = LedgerRequest::with(['client', 'uploader']);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('client_id', auth()->id());
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->whereDate('request_date', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('request_date', '<=', $request->date_to);
        }

        $requests = $query->orderBy('created_at', 'desc')
                         ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $requests
        ]);
    }

    /**
     * Create ledger request (Client)
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'request_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $ledgerRequest = LedgerRequest::create([
            'client_id' => auth()->id(),
            'request_date' => $request->request_date ?? now(),
            'status' => LedgerRequest::STATUS_PENDING,
        ]);

        $ledgerRequest->load('client');

        return response()->json([
            'success' => true,
            'message' => 'Ledger request created successfully',
            'data' => $ledgerRequest
        ], 201);
    }

    /**
     * Get ledger request details
     */
    public function show(LedgerRequest $ledgerRequest): JsonResponse
    {
        // Check if user can view this request
        if (auth()->user()->role === User::ROLE_CLIENT && $ledgerRequest->client_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this request'
            ], 403);
        }

        $ledgerRequest->load(['client', 'uploader']);

        return response()->json([
            'success' => true,
            'data' => $ledgerRequest
        ]);
    }

    /**
     * Update ledger request
     */
    public function update(Request $request, LedgerRequest $ledgerRequest): JsonResponse
    {
        // Only client can update their own request
        if ($ledgerRequest->client_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update this request'
            ], 403);
        }

        // Only allow updates if status is pending
        if ($ledgerRequest->status !== LedgerRequest::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot update request that is not pending'
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'request_date' => 'sometimes|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $ledgerRequest->update($request->only(['request_date']));
        $ledgerRequest->load(['client', 'uploader']);

        return response()->json([
            'success' => true,
            'message' => 'Ledger request updated successfully',
            'data' => $ledgerRequest
        ]);
    }

    /**
     * Delete ledger request
     */
    public function destroy(LedgerRequest $ledgerRequest): JsonResponse
    {
        // Only client can delete their own request
        if ($ledgerRequest->client_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete this request'
            ], 403);
        }

        // Only allow deletion if status is pending
        if ($ledgerRequest->status !== LedgerRequest::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete request that is not pending'
            ], 400);
        }

        $ledgerRequest->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ledger request deleted successfully'
        ]);
    }

    /**
     * Update ledger request status
     */
    public function updateStatus(Request $request, LedgerRequest $ledgerRequest): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => ['required', 'string', Rule::in(array_keys(LedgerRequest::getStatuses()))]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $ledgerRequest->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'message' => 'Ledger request status updated successfully',
            'data' => [
                'id' => $ledgerRequest->id,
                'status' => $ledgerRequest->status,
                'formatted_status' => $ledgerRequest->formatted_status,
            ]
        ]);
    }

    /**
     * Get requests by status
     */
    public function getByStatus(Request $request, string $status): JsonResponse
    {
        if (!in_array($status, array_keys(LedgerRequest::getStatuses()))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid status'
            ], 400);
        }

        $query = LedgerRequest::with(['client', 'uploader'])
                             ->where('status', $status);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('client_id', auth()->id());
        }

        $requests = $query->orderBy('created_at', 'desc')
                         ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $requests
        ]);
    }

    /**
     * Admin: List all ledger requests
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $this->authorize('viewAny', LedgerRequest::class);

        $query = LedgerRequest::with(['client', 'uploader']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by client
        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        $requests = $query->orderBy('created_at', 'desc')
                         ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $requests
        ]);
    }

    /**
     * Admin: Upload ledger file
     */
    public function uploadLedger(Request $request, LedgerRequest $ledgerRequest): JsonResponse
    {
        $this->authorize('upload', $ledgerRequest);

        $validator = Validator::make($request->all(), [
            'ledger_file' => 'required|file|mimes:pdf,doc,docx,xls,xlsx|max:10240', // 10MB max
            'admin_remarks' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        // Store the file
        $file = $request->file('ledger_file');
        $fileName = 'ledger_' . $ledgerRequest->id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $filePath = $file->storeAs('ledgers', $fileName, 'private');

        $ledgerRequest->update([
            'status' => LedgerRequest::STATUS_UPLOADED,
            'ledger_file_path' => $filePath,
            'uploaded_at' => now(),
            'uploaded_by' => auth()->id(),
            'admin_remarks' => $request->admin_remarks,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ledger file uploaded successfully',
            'data' => [
                'id' => $ledgerRequest->id,
                'status' => $ledgerRequest->status,
                'uploaded_at' => $ledgerRequest->uploaded_at,
            ]
        ]);
    }

    /**
     * Admin: Confirm ledger request
     */
    public function confirmRequest(Request $request, LedgerRequest $ledgerRequest): JsonResponse
    {
        $this->authorize('confirm', $ledgerRequest);

        if ($ledgerRequest->status !== LedgerRequest::STATUS_UPLOADED) {
            return response()->json([
                'success' => false,
                'message' => 'Request must be uploaded before confirmation'
            ], 400);
        }

        $ledgerRequest->update([
            'status' => LedgerRequest::STATUS_CONFIRMED,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ledger request confirmed successfully',
            'data' => [
                'id' => $ledgerRequest->id,
                'status' => $ledgerRequest->status,
            ]
        ]);
    }

    /**
     * Admin: Reject ledger request
     */
    public function rejectRequest(Request $request, LedgerRequest $ledgerRequest): JsonResponse
    {
        $this->authorize('reject', $ledgerRequest);

        $validator = Validator::make($request->all(), [
            'admin_remarks' => 'required|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $ledgerRequest->update([
            'status' => LedgerRequest::STATUS_REJECTED,
            'admin_remarks' => $request->admin_remarks,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ledger request rejected successfully',
            'data' => [
                'id' => $ledgerRequest->id,
                'status' => $ledgerRequest->status,
            ]
        ]);
    }

    /**
     * Download ledger file
     */
    public function downloadLedger(LedgerRequest $ledgerRequest): JsonResponse
    {
        // Check if user can download this file
        if (auth()->user()->role === User::ROLE_CLIENT && $ledgerRequest->client_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to download this file'
            ], 403);
        }

        if (!$ledgerRequest->isAvailableForDownload()) {
            return response()->json([
                'success' => false,
                'message' => 'Ledger file is not available for download'
            ], 400);
        }

        if (!Storage::disk('private')->exists($ledgerRequest->ledger_file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'File not found'
            ], 404);
        }

        return response()->download(
            Storage::disk('private')->path($ledgerRequest->ledger_file_path),
            'ledger_' . $ledgerRequest->id . '.pdf'
        );
    }
}
