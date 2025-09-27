# RD & Company CRM Module - API Documentation

## Overview
This document provides comprehensive API documentation for the RD & Company CRM module. All APIs follow RESTful conventions and return JSON responses.

## Base URL
```
http://localhost:8000/api
```

## Authentication
All protected endpoints require authentication using Laravel Sanctum tokens. Include the token in the Authorization header:
```
Authorization: Bearer {your_token}
```

## Response Format
All API responses follow this standard format:
```json
{
    "success": true|false,
    "message": "Response message",
    "data": {...},
    "errors": {...} // Only present on validation errors
}
```

## User Roles
- **admin**: Full system access
- **sales_person**: Sales reporting, client visits, order management
- **office_staff**: Task management, attendance, order processing
- **client**: Order placement, ledger requests, limited access

---

## 🔐 Authentication APIs

### POST /api/auth/login
**Description**: User login
**Access**: Public

**Request Body**:
```json
{
    "email": "user@example.com",
    "password": "password123"
}
```

**Response**:
```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "user@example.com",
            "role": "admin",
            "phone": "+1234567890",
            "address": "123 Main St",
            "module_access": ["order_management", "user_management"]
        },
        "token": "1|abc123...",
        "token_type": "Bearer"
    }
}
```

### POST /api/auth/logout
**Description**: User logout
**Access**: Authenticated

**Response**:
```json
{
    "success": true,
    "message": "Logout successful"
}
```

### GET /api/auth/me
**Description**: Get current user profile
**Access**: Authenticated

**Response**:
```json
{
    "success": true,
    "data": {
        "id": 1,
        "name": "John Doe",
        "email": "user@example.com",
        "role": "admin",
        "phone": "+1234567890",
        "address": "123 Main St",
        "module_access": ["order_management", "user_management"],
        "is_active": true,
        "created_at": "2024-01-01T00:00:00.000000Z",
        "updated_at": "2024-01-01T00:00:00.000000Z"
    }
}
```

### POST /api/auth/change-password
**Description**: Change user password
**Access**: Authenticated

**Request Body**:
```json
{
    "current_password": "oldpassword",
    "new_password": "newpassword",
    "new_password_confirmation": "newpassword"
}
```

---

## 👥 User Management APIs

### GET /api/users
**Description**: List all users
**Access**: Admin only

**Query Parameters**:
- `role` (optional): Filter by role
- `is_active` (optional): Filter by active status
- `search` (optional): Search by name or email
- `per_page` (optional): Items per page (default: 15)

### POST /api/users
**Description**: Create new user
**Access**: Admin only

**Request Body**:
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "role": "sales_person",
    "phone": "+1234567890",
    "address": "123 Main St",
    "module_access": ["order_management", "sales_reporting"],
    "is_active": true
}
```

### GET /api/users/{id}
**Description**: Get user details
**Access**: Authenticated (own profile or admin)

### PUT /api/users/{id}
**Description**: Update user
**Access**: Authenticated (own profile or admin)

### DELETE /api/users/{id}
**Description**: Delete user
**Access**: Admin only

### GET /api/users/roles
**Description**: Get available roles
**Access**: Authenticated

### PUT /api/users/{id}/role
**Description**: Update user role
**Access**: Admin only

### PUT /api/users/{id}/modules
**Description**: Update user module access
**Access**: Admin only

---

## 📦 Order Management APIs

### GET /api/orders
**Description**: List orders with filters
**Access**: Authenticated

**Query Parameters**:
- `status` (optional): Filter by status
- `client_id` (optional): Filter by client
- `date_from` (optional): Filter by start date
- `date_to` (optional): Filter by end date
- `search` (optional): Search in order details
- `per_page` (optional): Items per page

### POST /api/orders
**Description**: Create new order
**Access**: Authenticated

**Request Body**:
```json
{
    "client_id": 1,
    "order_details": "Product specifications and requirements",
    "remark": "Urgent delivery required",
    "status": "pending"
}
```

**Note**: For client users, `client_id` is automatically set to their own ID.

### GET /api/orders/{id}
**Description**: Get order details
**Access**: Authenticated (own orders or admin)

### PUT /api/orders/{id}
**Description**: Update order
**Access**: Authenticated (own orders or admin)

### DELETE /api/orders/{id}
**Description**: Delete order
**Access**: Admin only

### PUT /api/orders/{id}/status
**Description**: Update order status
**Access**: Authenticated

**Request Body**:
```json
{
    "status": "ordered_with_supplier"
}
```

### GET /api/orders/status/{status}
**Description**: Get orders by status
**Access**: Authenticated

### GET /api/orders/client/{clientId}
**Description**: Get orders by client
**Access**: Authenticated

### GET /api/orders/search
**Description**: Search orders
**Access**: Authenticated

**Query Parameters**:
- `q` (required): Search query

### GET /api/orders/statuses
**Description**: Get available order statuses
**Access**: Authenticated

---

## 📄 Ledger Request Management APIs

### GET /api/ledger-requests
**Description**: List ledger requests
**Access**: Authenticated

**Query Parameters**:
- `status` (optional): Filter by status
- `date_from` (optional): Filter by start date
- `date_to` (optional): Filter by end date

### POST /api/ledger-requests
**Description**: Create ledger request
**Access**: Client only

**Request Body**:
```json
{
    "request_date": "2024-01-01"
}
```

### GET /api/ledger-requests/{id}
**Description**: Get ledger request details
**Access**: Authenticated (own requests or admin)

### PUT /api/ledger-requests/{id}
**Description**: Update ledger request
**Access**: Client only (own requests)

### DELETE /api/ledger-requests/{id}
**Description**: Delete ledger request
**Access**: Client only (own requests, pending status only)

### PUT /api/ledger-requests/{id}/status
**Description**: Update ledger request status
**Access**: Admin only

### GET /api/ledger-requests/status/{status}
**Description**: Get requests by status
**Access**: Authenticated

---

## 🔧 Admin Ledger Management APIs

### GET /api/admin/ledger-requests
**Description**: List all ledger requests
**Access**: Admin only

### POST /api/admin/ledger-requests/{id}/upload
**Description**: Upload ledger file
**Access**: Admin only

**Request Body** (multipart/form-data):
- `ledger_file` (required): PDF/DOC file (max 10MB)
- `admin_remarks` (optional): Admin notes

### PUT /api/admin/ledger-requests/{id}/confirm
**Description**: Confirm ledger request
**Access**: Admin only

### PUT /api/admin/ledger-requests/{id}/reject
**Description**: Reject ledger request
**Access**: Admin only

**Request Body**:
```json
{
    "admin_remarks": "Reason for rejection"
}
```

### GET /api/admin/ledger-requests/{id}/download
**Description**: Download ledger file
**Access**: Admin only

---

## ✅ Daily Task Management APIs

### GET /api/tasks
**Description**: List user's tasks
**Access**: Authenticated

**Query Parameters**:
- `status` (optional): Filter by status
- `priority` (optional): Filter by priority
- `date` (optional): Filter by date
- `user_id` (optional): Filter by user (Admin/Manager only)

### POST /api/tasks
**Description**: Create new task
**Access**: Authenticated

**Request Body**:
```json
{
    "task_title": "Follow up with client",
    "task_description": "Call client regarding order status",
    "task_date": "2024-01-01",
    "priority": "high",
    "due_date": "2024-01-03",
    "remarks": "Important client",
    "user_id": 1
}
```

### GET /api/tasks/{id}
**Description**: Get task details
**Access**: Authenticated (own tasks or admin)

### PUT /api/tasks/{id}
**Description**: Update task
**Access**: Authenticated (own tasks or admin)

### DELETE /api/tasks/{id}
**Description**: Delete task
**Access**: Authenticated (own tasks or admin)

### PUT /api/tasks/{id}/status
**Description**: Update task status
**Access**: Authenticated

### PUT /api/tasks/{id}/complete
**Description**: Mark task as completed
**Access**: Authenticated

### GET /api/tasks/status/{status}
**Description**: Get tasks by status
**Access**: Authenticated

### GET /api/tasks/priority/{priority}
**Description**: Get tasks by priority
**Access**: Authenticated

### GET /api/tasks/overdue
**Description**: Get overdue tasks
**Access**: Authenticated

### GET /api/tasks/date/{date}
**Description**: Get tasks by date
**Access**: Authenticated

### GET /api/tasks/user/{userId}
**Description**: Get tasks for specific user
**Access**: Admin/Manager only

### POST /api/tasks/assign
**Description**: Assign task to user
**Access**: Admin/Manager only

---

## ⏰ Attendance Management APIs

### GET /api/attendance
**Description**: List attendance records
**Access**: Office Staff/Sales Person/Admin

**Query Parameters**:
- `user_id` (optional): Filter by user
- `status` (optional): Filter by status
- `date_from` (optional): Filter by start date
- `date_to` (optional): Filter by end date

### POST /api/attendance
**Description**: Create attendance record
**Access**: Admin only

### POST /api/attendance/check-in
**Description**: Check in
**Access**: Office Staff/Sales Person

**Request Body**:
```json
{
    "location": "Office"
}
```

### POST /api/attendance/check-out
**Description**: Check out
**Access**: Office Staff/Sales Person

**Request Body**:
```json
{
    "remarks": "Work completed"
}
```

### GET /api/attendance/today
**Description**: Get today's attendance
**Access**: Office Staff/Sales Person

### GET /api/attendance/date/{date}
**Description**: Get attendance by date
**Access**: Authenticated

### GET /api/attendance/range
**Description**: Get attendance by date range
**Access**: Authenticated

**Query Parameters**:
- `date_from` (required): Start date
- `date_to` (required): End date

### GET /api/attendance/status/{status}
**Description**: Get attendance by status
**Access**: Authenticated

### GET /api/attendance/user/{userId}
**Description**: Get user's attendance
**Access**: Admin only

### GET /api/attendance/report
**Description**: Generate attendance report
**Access**: Authenticated

### GET /api/attendance/summary
**Description**: Get attendance summary
**Access**: Authenticated

---

## 📊 Sales Reporting APIs

### GET /api/sales-reports
**Description**: List sales reports
**Access**: Authenticated

**Query Parameters**:
- `date_from` (optional): Filter by start date
- `date_to` (optional): Filter by end date
- `sales_person_id` (optional): Filter by sales person
- `client_id` (optional): Filter by client
- `min_order_value` (optional): Filter by minimum order value
- `max_order_value` (optional): Filter by maximum order value

### POST /api/sales-reports
**Description**: Create sales report
**Access**: Sales Person only

**Request Body**:
```json
{
    "visit_date": "2024-01-01",
    "client_id": 1,
    "order_id": 1,
    "order_value": 5000.00,
    "remarks": "Successful visit",
    "visit_duration": 60,
    "visit_purpose": "Product demonstration",
    "client_feedback": "Very interested",
    "follow_up_required": true,
    "follow_up_date": "2024-01-08"
}
```

### GET /api/sales-reports/{id}
**Description**: Get sales report details
**Access**: Authenticated (own reports or admin)

### PUT /api/sales-reports/{id}
**Description**: Update sales report
**Access**: Sales Person only (own reports)

### DELETE /api/sales-reports/{id}
**Description**: Delete sales report
**Access**: Sales Person only (own reports)

### POST /api/sales-reports/{id}/photo
**Description**: Upload visit photo
**Access**: Sales Person only (own reports)

**Request Body** (multipart/form-data):
- `visit_photo` (required): Image file (max 5MB)

### GET /api/sales-reports/{id}/photo
**Description**: Get visit photo
**Access**: Authenticated (own reports or admin)

### GET /api/sales-reports/date/{date}
**Description**: Get reports by date
**Access**: Authenticated

### GET /api/sales-reports/client/{clientId}
**Description**: Get reports by client
**Access**: Authenticated

### GET /api/sales-reports/salesperson/{userId}
**Description**: Get reports by salesperson
**Access**: Authenticated

### GET /api/sales-reports/analytics
**Description**: Get sales analytics
**Access**: Authenticated

### GET /api/sales-reports/summary
**Description**: Get sales summary
**Access**: Authenticated

### GET /api/sales-reports/top-clients
**Description**: Get top clients
**Access**: Authenticated

### GET /api/sales-reports/performance
**Description**: Get salesperson performance
**Access**: Admin only

---

## 🔐 Module Access Management APIs

### GET /api/modules
**Description**: List available modules
**Access**: Authenticated

### GET /api/modules/permissions
**Description**: List available permissions
**Access**: Authenticated

### GET /api/modules/{userId}/access
**Description**: Get user's module access
**Access**: Authenticated (own access or admin)

### PUT /api/modules/{userId}/access
**Description**: Update user's module access
**Access**: Admin only

### POST /api/modules/assign
**Description**: Assign module access
**Access**: Admin only

**Request Body**:
```json
{
    "user_id": 1,
    "module_name": "order_management",
    "permissions": ["view", "create", "edit"],
    "is_active": true
}
```

### DELETE /api/modules/revoke
**Description**: Revoke module access
**Access**: Admin only

**Request Body**:
```json
{
    "user_id": 1,
    "module_name": "order_management"
}
```

---

## 📊 Status Codes

- **200**: Success
- **201**: Created
- **400**: Bad Request
- **401**: Unauthorized
- **403**: Forbidden
- **404**: Not Found
- **422**: Validation Error
- **500**: Internal Server Error

## 🔒 Error Handling

All errors follow this format:
```json
{
    "success": false,
    "message": "Error description",
    "errors": {
        "field_name": ["Validation error message"]
    }
}
```

## 📝 Notes

1. **Pagination**: Most list endpoints support pagination with `per_page` parameter
2. **Filtering**: Most endpoints support various filtering options
3. **Role-based Access**: All endpoints respect user roles and permissions
4. **File Uploads**: Use `multipart/form-data` for file uploads
5. **Date Format**: Use `YYYY-MM-DD` format for dates
6. **Time Format**: Use ISO 8601 format for timestamps

## 🚀 Getting Started

1. **Login**: Use `/api/auth/login` to get authentication token
2. **Set Token**: Include token in Authorization header for protected endpoints
3. **Check Permissions**: Use `/api/modules/{userId}/access` to check user permissions
4. **Start Using**: Begin with basic CRUD operations for your role

---

*This documentation is automatically generated and updated with the API changes.*
