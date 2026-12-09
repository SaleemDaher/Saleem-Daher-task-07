<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Specialty;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class ClinicController extends Controller
{
    use ApiResponse;

    public function specialties()
    {
        return $this->success(Specialty::with('doctors.user')->get());
    }

    public function storeSpecialty(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|unique:specialties,name',
            'description' => 'nullable|string',
        ]);

        $specialty = Specialty::create($data);
        return $this->success($specialty, '?? ????? ?????? ?????', 201);
    }

    public function doctors()
    {
        return $this->success(Doctor::with(['user', 'specialties', 'schedules'])->get());
    }

    public function storeDoctor(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:20',
            'bio' => 'nullable|string',
            'visit_duration_minutes' => 'required|integer|min:10|max:120',
            'specialty_ids' => 'required|array',
            'specialty_ids.*' => 'exists:specialties,id',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
        ]);
        $user->assignRole('doctor');

        $doctor = Doctor::create([
            'user_id' => $user->id,
            'bio' => $data['bio'] ?? null,
            'visit_duration_minutes' => $data['visit_duration_minutes'],
        ]);
        $doctor->specialties()->attach($data['specialty_ids']);

        return $this->success($doctor->load(['user', 'specialties']), '?? ????? ?????? ?????', 201);
    }

    public function setDoctorSchedule(Request $request, Doctor $doctor)
    {
        $data = $request->validate([
            'schedules' => 'required|array',
            'schedules.*.day_of_week' => 'required|integer|min:0|max:6',
            'schedules.*.start_time' => 'required|date_format:H:i',
            'schedules.*.end_time' => 'required|date_format:H:i|after:schedules.*.start_time',
        ]);

        $doctor->schedules()->delete();
        foreach ($data['schedules'] as $item) {
            DoctorSchedule::create([
                'doctor_id' => $doctor->id,
                'day_of_week' => $item['day_of_week'],
                'start_time' => $item['start_time'],
                'end_time' => $item['end_time'],
            ]);
        }

        return $this->success($doctor->load('schedules'), '?? ????? ???? ???? ?????? ?????');
    }
}
