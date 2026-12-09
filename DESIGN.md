
1. Project Overview
This project is a RESTful API built with Laravel to manage a dental clinic, doctor schedules, appointments, and medical records.

Main components:
- AuthController: Handles patient registration, JWT login, profile info, and logout.
- AdminController: Manages roles, permissions (with protection on the admin role), and lifting patient restrictions.
- ClinicController: Handles specialties, doctors, and weekly working schedules.
- AppointmentController: Calculates available time slots, books appointments using database transactions and row locking to prevent double bookings, and updates appointment statuses.
- MedicalRecordController: Handles reading and writing medical diagnosis and prescriptions.
- ApiResponse Trait: Keeps all JSON responses in the same format (status, message, data/errors).

Security is handled using JWT (php-open-source-saver/jwt-auth) for authentication and spatie/laravel-permission to check permissions on every route.

2. API Routes

Auth:
- POST /api/register (Create new patient account)
- POST /api/login (Login and get JWT token)
- GET /api/me (Get current user data)
- POST /api/logout (Invalidate token)

Admin (requires manage-roles / unrestrict-patient):
- GET /api/roles (List all roles)
- GET /api/permissions (List all permissions)
- PUT /api/roles/{role}/permissions (Update role permissions)
- DELETE /api/roles/{role} (Delete a role)
- POST /api/users/{user}/unrestrict (Remove booking restriction from a patient)

Clinic Info & Setup:
- GET /api/specialties (List specialties - view-clinic-info)
- POST /api/specialties (Add specialty - manage-specialties)
- GET /api/doctors (List doctors and schedules - view-clinic-info)
- POST /api/doctors (Add doctor - manage-doctors)
- POST /api/doctors/{doctor}/schedules (Set doctor schedule - manage-doctors)
- GET /api/doctors/{doctor}/available-slots?date=YYYY-MM-DD (Get free time slots - view-clinic-info)

Appointments & Medical Records:
- GET /api/appointments (List appointments based on user role)
- POST /api/appointments (Book a new appointment - book-appointment)
- PATCH /api/appointments/{appointment}/confirm (Confirm pending appointment - view-all-appointments)
- PATCH /api/appointments/{appointment}/cancel (Cancel appointment - cancel-appointment)
- PATCH /api/appointments/{appointment}/arrive (Mark patient arrived - mark-arrived)
- PATCH /api/appointments/{appointment}/no-show (Mark no-show and apply 14-day block if >= 2 in 60 days - mark-no-show)
- GET /api/appointments/{appointment}/medical-record (Read medical record - read-medical-record)
- POST /api/appointments/{appointment}/medical-record (Save diagnosis and complete appointment - write-medical-record)
