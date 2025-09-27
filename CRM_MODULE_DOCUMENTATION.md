# RD & Company CRM Module - Models Documentation

## Overview
This CRM module is designed for RD & Company with role-based access control and comprehensive business management features.

## User Roles
- **Admin**: Full system access
- **Sales Person**: Sales reporting, client visits, order management
- **Office Staff**: Task management, attendance, order processing
- **Client**: Order placement, ledger requests, limited access

## Models Structure

### 1. User Model (`app/Models/User.php`)
**Purpose**: Central user management with role-based access control

**Key Features**:
- Role-based authentication (Admin, Sales Person, Office Staff, Client)
- Module access control
- Relationships with all other models

**Fields**:
- `name`: User's full name
- `email`: Email address (unique)
- `password`: Hashed password
- `role`: User role (admin, sales_person, office_staff, client)
- `phone`: Contact number
- `address`: User address
- `is_active`: Account status
- `module_access`: JSON array of accessible modules

**Relationships**:
- `orders()`: Has many orders
- `ledgerRequests()`: Has many ledger requests
- `dailyTasks()`: Has many daily tasks
- `attendanceRecords()`: Has many attendance records
- `salesReports()`: Has many sales reports

### 2. Order Model (`app/Models/Order.php`)
**Purpose**: Order management system with status tracking

**Key Features**:
- Client order management
- Status tracking (Pending → Ordered with Supplier → Billing & Dispatch → Delivered)
- Auto-selection for client users
- Remark system

**Fields**:
- `client_id`: Foreign key to User (client)
- `order_details`: Order description/details
- `remark`: Additional notes
- `status`: Order status
- `created_by`: User who created the order
- `updated_by`: User who last updated the order

**Status Flow**:
1. **Pending**: Initial order status
2. **Ordered with Supplier**: Order placed with supplier
3. **Billing & Dispatch**: Order being processed for delivery
4. **Delivered**: Order completed

### 3. LedgerRequest Model (`app/Models/LedgerRequest.php`)
**Purpose**: Client ledger request and management system

**Key Features**:
- Client-initiated ledger requests
- Admin upload functionality
- Status tracking (Pending → Uploaded → Confirmed/Rejected)
- File management for ledger documents

**Fields**:
- `client_id`: Foreign key to User (client)
- `request_date`: Date of request
- `status`: Request status
- `admin_remarks`: Admin notes
- `ledger_file_path`: Path to uploaded ledger file
- `uploaded_at`: Upload timestamp
- `uploaded_by`: Admin who uploaded the file

**Workflow**:
1. Client places ledger request
2. Admin uploads ledger file
3. Request status changes to "Uploaded"
4. Admin confirms request
5. Client can download/view ledger

### 4. DailyTask Model (`app/Models/DailyTask.php`)
**Purpose**: Task management system for all users

**Key Features**:
- Task creation and assignment
- Priority levels (Low, Medium, High, Urgent)
- Status tracking (Pending → Done → Completed)
- Due date management
- Overdue task detection

**Fields**:
- `user_id`: Foreign key to User
- `task_title`: Task title
- `task_description`: Detailed task description
- `task_date`: Date of task
- `status`: Task status
- `priority`: Task priority level
- `due_date`: Task due date
- `completed_at`: Completion timestamp
- `remarks`: Additional notes

### 5. Attendance Model (`app/Models/Attendance.php`)
**Purpose**: Attendance tracking for office staff and sales persons

**Key Features**:
- Check-in/Check-out tracking
- Automatic hour calculation
- Overtime calculation
- Late arrival detection
- Location and IP tracking

**Fields**:
- `user_id`: Foreign key to User
- `attendance_date`: Date of attendance
- `check_in_time`: Check-in timestamp
- `check_out_time`: Check-out timestamp
- `status`: Attendance status
- `total_hours`: Calculated working hours
- `overtime_hours`: Calculated overtime
- `remarks`: Additional notes
- `location`: Check-in location
- `ip_address`: Check-in IP address

**Status Types**:
- **Present**: Full day attendance
- **Absent**: No attendance
- **Late**: Late arrival
- **Half Day**: Partial attendance
- **Leave**: Authorized absence

### 6. SalesReport Model (`app/Models/SalesReport.php`)
**Purpose**: Sales person visit and reporting system

**Key Features**:
- Client visit tracking
- Order value recording
- Visit photo upload
- Follow-up management
- Sales analytics

**Fields**:
- `sales_person_id`: Foreign key to User (sales person)
- `visit_date`: Date of visit
- `client_id`: Foreign key to User (client visited)
- `order_id`: Foreign key to Order (if order placed)
- `visit_photo`: Path to visit photo
- `order_value`: Value of order placed
- `remarks`: Visit remarks
- `visit_duration`: Duration of visit
- `visit_purpose`: Purpose of visit
- `client_feedback`: Client feedback
- `follow_up_required`: Boolean for follow-up needed
- `follow_up_date`: Scheduled follow-up date

### 7. ModuleAccess Model (`app/Models/ModuleAccess.php`)
**Purpose**: Granular module and permission management

**Key Features**:
- Module-based access control
- Permission-level management
- User-specific module access
- Active/inactive status

**Fields**:
- `user_id`: Foreign key to User
- `module_name`: Module identifier
- `permissions`: JSON array of permissions
- `is_active`: Access status

**Available Modules**:
- Order Management
- Ledger Management
- Task Management
- Attendance
- Sales Reporting
- User Management
- Dashboard

**Available Permissions**:
- View: Read access
- Create: Create new records
- Edit: Modify existing records
- Delete: Remove records
- Approve: Approval authority
- Export: Data export capability

## Usage Examples

### Creating a New Order
```php
$order = Order::create([
    'client_id' => $clientId,
    'order_details' => 'Product specifications and requirements',
    'remark' => 'Urgent delivery required',
    'status' => Order::STATUS_PENDING,
    'created_by' => auth()->id(),
]);
```

### Managing Ledger Requests
```php
// Client places request
$request = LedgerRequest::create([
    'client_id' => $clientId,
    'request_date' => now(),
    'status' => LedgerRequest::STATUS_PENDING,
]);

// Admin uploads ledger
$request->update([
    'status' => LedgerRequest::STATUS_UPLOADED,
    'ledger_file_path' => $filePath,
    'uploaded_at' => now(),
    'uploaded_by' => auth()->id(),
]);
```

### Task Management
```php
$task = DailyTask::create([
    'user_id' => $userId,
    'task_title' => 'Follow up with client',
    'task_description' => 'Call client regarding order status',
    'task_date' => today(),
    'priority' => DailyTask::PRIORITY_HIGH,
    'due_date' => now()->addDays(2),
    'status' => DailyTask::STATUS_PENDING,
]);
```

### Attendance Tracking
```php
$attendance = Attendance::create([
    'user_id' => $userId,
    'attendance_date' => today(),
    'check_in_time' => now(),
    'status' => Attendance::STATUS_PRESENT,
    'location' => 'Office',
    'ip_address' => request()->ip(),
]);
```

## Database Migrations Required

You'll need to create migrations for each model with appropriate indexes and foreign key constraints. The models are designed to work with Laravel's Eloquent ORM and follow Laravel conventions.

## Security Considerations

1. **Role-based Access**: Implement middleware to check user roles
2. **Module Permissions**: Verify module access before allowing actions
3. **File Uploads**: Secure file upload for ledger documents and visit photos
4. **Data Validation**: Implement proper validation rules
5. **Audit Trail**: Consider adding audit logging for sensitive operations

## Next Steps

1. Create database migrations
2. Implement controllers for each model
3. Create API routes and middleware
4. Build frontend interfaces
5. Implement file upload functionality
6. Add email notifications
7. Create reporting dashboards
