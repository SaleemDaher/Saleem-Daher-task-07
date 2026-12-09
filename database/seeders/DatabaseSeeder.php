<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;
use App\Models\Specialty;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Appointment;
use App\Models\MedicalRecord;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'manage-roles', 'manage-specialties', 'manage-doctors', 'unrestrict-patient',
            'view-clinic-info', 'book-appointment', 'view-all-appointments',
            'view-own-appointments', 'cancel-appointment', 'mark-arrived',
            'mark-no-show', 'read-medical-record', 'write-medical-record', 'register-patient'
        ];

        foreach ($permissions as $perm) {
            Permission::create(['name' => $perm, 'guard_name' => 'api']);
        }

        $adminRole = Role::create(['name' => 'admin', 'guard_name' => 'api']);
        $adminRole->givePermissionTo($permissions);

        $recepRole = Role::create(['name' => 'receptionist', 'guard_name' => 'api']);
        $recepRole->givePermissionTo([
            'register-patient', 'view-clinic-info', 'book-appointment',
            'view-all-appointments', 'cancel-appointment', 'mark-arrived', 'mark-no-show'
        ]);

        $doctorRole = Role::create(['name' => 'doctor', 'guard_name' => 'api']);
        $doctorRole->givePermissionTo([
            'view-clinic-info', 'view-own-appointments', 'mark-no-show',
            'read-medical-record', 'write-medical-record'
        ]);

        $patientRole = Role::create(['name' => 'patient', 'guard_name' => 'api']);
        $patientRole->givePermissionTo([
            'view-clinic-info', 'book-appointment', 'view-own-appointments',
            'cancel-appointment', 'read-medical-record'
        ]);

        $admin = User::create(['name' => '?????? ?????', 'email' => 'admin@clinic.com', 'password' => 'password123', 'phone' => '0999000001']);
        $admin->assignRole($adminRole);

        $recep = User::create(['name' => '???? ?????????', 'email' => 'reception@clinic.com', 'password' => 'password123', 'phone' => '0999000002']);
        $recep->assignRole($recepRole);

        $spec1 = Specialty::create(['name' => '????? ???????', 'description' => '???? ?????? ?????? ???????']);
        $spec2 = Specialty::create(['name' => '???? ????? ???????', 'description' => '??? ????? ???? ???????']);
        $spec3 = Specialty::create(['name' => '????? ???? ????????', 'description' => '??? ????? ?????? ?????']);

        $docUser1 = User::create(['name' => '?. ???? ?????', 'email' => 'doctor1@clinic.com', 'password' => 'password123', 'phone' => '0999111111']);
        $docUser1->assignRole($doctorRole);
        $doc1 = Doctor::create(['user_id' => $docUser1->id, 'bio' => '?????? ????? ???? 10 ?????', 'visit_duration_minutes' => 30]);
        $doc1->specialties()->attach([$spec1->id, $spec2->id]);
        foreach ([0, 1, 2, 3, 4] as $day) {
            DoctorSchedule::create(['doctor_id' => $doc1->id, 'day_of_week' => $day, 'start_time' => '09:00:00', 'end_time' => '15:00:00']);
        }

        $docUser2 = User::create(['name' => '?. ???? ???', 'email' => 'doctor2@clinic.com', 'password' => 'password123', 'phone' => '0999222222']);
        $docUser2->assignRole($doctorRole);
        $doc2 = Doctor::create(['user_id' => $docUser2->id, 'bio' => '??????? ???? ??????', 'visit_duration_minutes' => 45]);
        $doc2->specialties()->attach([$spec2->id]);
        foreach ([1, 3, 6] as $day) {
            DoctorSchedule::create(['doctor_id' => $doc2->id, 'day_of_week' => $day, 'start_time' => '10:00:00', 'end_time' => '16:00:00']);
        }

        $docUser3 = User::create(['name' => '?. ???? ????', 'email' => 'doctor3@clinic.com', 'password' => 'password123', 'phone' => '0999333333']);
        $docUser3->assignRole($doctorRole);
        $doc3 = Doctor::create(['user_id' => $docUser3->id, 'bio' => '??????? ????? ??????', 'visit_duration_minutes' => 30]);
        $doc3->specialties()->attach([$spec3->id]);
        foreach ([0, 2, 4] as $day) {
            DoctorSchedule::create(['doctor_id' => $doc3->id, 'day_of_week' => $day, 'start_time' => '12:00:00', 'end_time' => '18:00:00']);
        }

        $pat1 = User::create(['name' => '???? ????', 'email' => 'patient1@clinic.com', 'password' => 'password123', 'phone' => '0988111111']);
        $pat1->assignRole($patientRole);

        $pat2 = User::create(['name' => '??? ?????', 'email' => 'patient2@clinic.com', 'password' => 'password123', 'phone' => '0988222222']);
        $pat2->assignRole($patientRole);

        $patRestricted = User::create(['name' => '??? ??????', 'email' => 'restricted@clinic.com', 'password' => 'password123', 'phone' => '0988333333', 'restricted_until' => now()->addDays(10)]);
        $patRestricted->assignRole($patientRole);

        $appCompleted = Appointment::create([
            'patient_id' => $pat1->id, 'doctor_id' => $doc1->id, 'specialty_id' => $spec1->id,
            'appointment_date' => now()->subDays(5)->toDateString(), 'start_time' => '10:00:00', 'end_time' => '10:30:00',
            'status' => 'completed', 'booked_by' => $recep->id
        ]);
        MedicalRecord::create([
            'appointment_id' => $appCompleted->id, 'doctor_id' => $doc1->id,
            'diagnosis' => '????? ???? ?? ??????? ????????', 'prescription' => '???? ???? ???? ????? ??????', 'notes' => '?????? ??? ???'
        ]);

        Appointment::create([
            'patient_id' => $pat1->id, 'doctor_id' => $doc1->id, 'specialty_id' => $spec1->id,
            'appointment_date' => now()->toDateString(), 'start_time' => '11:00:00', 'end_time' => '11:30:00',
            'status' => 'arrived', 'booked_by' => $recep->id
        ]);

        Appointment::create([
            'patient_id' => $pat2->id, 'doctor_id' => $doc2->id, 'specialty_id' => $spec2->id,
            'appointment_date' => now()->addDays(2)->toDateString(), 'start_time' => '10:00:00', 'end_time' => '10:45:00',
            'status' => 'confirmed', 'booked_by' => $pat2->id
        ]);
    }
}
