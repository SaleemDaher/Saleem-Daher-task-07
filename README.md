Dental_clinic management API

RESTful API built with Laravel for managing dental clinic appointments, doctor schedules, roles/permissions, and medical records.

## Installation Steps

1. Clone the repository:
   git clone https://github.com
   cd Saleem-Daher-task-07

2. Install PHP dependencies:
   composer install

3. Create environment file and generate keys:
   cp .env.example .env
   php artisan key:generate
   php artisan jwt:secret

4. Configure MySQL database in .env:
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=dental_clinic
   DB_USERNAME=root
   DB_PASSWORD=

5. Run migrations and seed test data:
   php artisan migrate --seed

6. Start the local server:
   php artisan serve

Test Accounts (Password for all: password123)

| Role | Email | Details |
| Admin | admin@clinic.com | Full access to roles, doctors, specialties, and appointments |
| Receptionist | reception@clinic.com | Books appointments, registers patients, marks arrival/no-show |
| Doctor 1 | doctor1@clinic.com | Orthodontics & Endodontics (30 min per visit) |
| Doctor 2 | doctor2@clinic.com | Endodontics (45 min per visit) |
| Doctor 3 | doctor3@clinic.com | Oral Surgery (30 min per visit) |
| Patient 1 | patient1@clinic.com | Active patient with completed and arrived appointments |
| Patient 2 | patient2@clinic.com | Active patient with an upcoming appointment |
| Restricted Patient | restricted@clinic.com | Blocked from booking until restriction expires |
