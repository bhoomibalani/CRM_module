<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /**
     * List orders with filters
     */
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['client', 'creator', 'updater']);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('client_id', auth()->id());
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by client
        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Search in order details
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('order_details', 'like', "%{$search}%")
                  ->orWhere('remark', 'like', "%{$search}%");
            });
        }

        $orders = $query->orderBy('created_at', 'desc')
                       ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $orders
        ]);
    }

    /**
     * Create new order
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'client_id' => 'required|exists:users,id',
            'order_details' => 'required|string',
            'remark' => 'nullable|string|max:1000',
            'status' => ['nullable', 'string', Rule::in(array_keys(Order::getStatuses()))]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        // Auto-select client for client users
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $request->merge(['client_id' => auth()->id()]);
        }

        $order = Order::create([
            'client_id' => $request->client_id,
            'order_details' => $request->order_details,
            'remark' => $request->remark,
            'status' => $request->status ?? Order::STATUS_PENDING,
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        $order->load(['client', 'creator']);

        return response()->json([
            'success' => true,
            'message' => 'Order created successfully',
            'data' => $order
        ], 201);
    }

    /**
     * Get order details
     */
    public function show(Order $order): JsonResponse
    {
        // Check if user can view this order
        if (auth()->user()->role === User::ROLE_CLIENT && $order->client_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this order'
            ], 403);
        }

        $order->load(['client', 'creator', 'updater']);

        return response()->json([
            'success' => true,
            'data' => $order
        ]);
    }

    /**
     * Update order
     */
    public function update(Request $request, Order $order): JsonResponse
    {
        // Check if user can update this order
        if (auth()->user()->role === User::ROLE_CLIENT && $order->client_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update this order'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'order_details' => 'sometimes|required|string',
            'remark' => 'nullable|string|max:1000',
            'status' => ['sometimes', 'string', Rule::in(array_keys(Order::getStatuses()))]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $order->update([
            ...$request->only(['order_details', 'remark', 'status']),
            'updated_by' => auth()->id(),
        ]);

        $order->load(['client', 'creator', 'updater']);

        return response()->json([
            'success' => true,
            'message' => 'Order updated successfully',
            'data' => $order
        ]);
    }

    /**
     * Delete order
     */
    public function destroy(Order $order): JsonResponse
    {
        // Only admin can delete orders
        if (auth()->user()->role !== User::ROLE_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can delete orders'
            ], 403);
        }

        $order->delete();

        return response()->json([
            'success' => true,
            'message' => 'Order deleted successfully'
        ]);
    }

    /**
     * Update order status
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => ['required', 'string', Rule::in(array_keys(Order::getStatuses()))]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $order->update([
            'status' => $request->status,
            'updated_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Order status updated successfully',
            'data' => [
                'id' => $order->id,
                'status' => $order->status,
                'formatted_status' => $order->formatted_status,
            ]
        ]);
    }

    /**
     * Get orders by status
     */
    public function getByStatus(Request $request, string $status): JsonResponse
    {
        if (!in_array($status, array_keys(Order::getStatuses()))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid status'
            ], 400);
        }

        $query = Order::with(['client', 'creator'])
                     ->where('status', $status);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('client_id', auth()->id());
        }

        $orders = $query->orderBy('created_at', 'desc')
                       ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $orders
        ]);
    }

    /**
     * Get orders by client
     */
    public function getByClient(Request $request, int $clientId): JsonResponse
    {
        $query = Order::with(['client', 'creator'])
                     ->where('client_id', $clientId);

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT && $clientId !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this client\'s orders'
            ], 403);
        }

        $orders = $query->orderBy('created_at', 'desc')
                       ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $orders
        ]);
    }

    /**
     * Search orders
     */
    public function search(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'q' => 'required|string|min:2'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $query = Order::with(['client', 'creator']);
        $search = $request->q;

        // Apply role-based filtering
        if (auth()->user()->role === User::ROLE_CLIENT) {
            $query->where('client_id', auth()->id());
        }

        $query->where(function($q) use ($search) {
            $q->where('order_details', 'like', "%{$search}%")
              ->orWhere('remark', 'like', "%{$search}%")
              ->orWhereHas('client', function($clientQuery) use ($search) {
                  $clientQuery->where('name', 'like', "%{$search}%")
                             ->orWhere('email', 'like', "%{$search}%");
              });
        });

        $orders = $query->orderBy('created_at', 'desc')
                       ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $orders
        ]);
    }

    /**
     * Get available order statuses
     */
    public function getStatuses(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Order::getStatuses()
        ]);
    }
}
