<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    use ApiResponse;

    public function availableSlots(Request $request, Doctor $doctor)
    {
        $request->validate(['date' => 'required|date|after_or_equal:today']);
        $date = Carbon::parse($request->date);
        $schedule = $doctor->schedules()->where('day_of_week', $date->dayOfWeek)->first();

        if (!$schedule) {
            return $this->success([], '?????? ?? ????? ?? ??? ?????');
        }

        $bookedTimes = Appointment::where('doctor_id', $doctor->id)
            ->where('appointment_date', $date->toDateString())
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->pluck('start_time')
            ->map(fn($t) => Carbon::parse($t)->format('H:i'))
            ->toArray();

        $slots = [];
        $current = Carbon::parse($date->toDateString() . ' ' . $schedule->start_time);
        $end = Carbon::parse($date->toDateString() . ' ' . $schedule->end_time);
        $duration = $doctor->visit_duration_minutes;

        while ($current->copy()->addMinutes($duration)->lte($end)) {
            $slotTime = $current->format('H:i');
            if (!$date->isToday() || $current->isFuture()) {
                if (!in_array($slotTime, $bookedTimes)) {
                    $slots[] = $slotTime;
                }
            }
            $current->addMinutes($duration);
        }

        return $this->success($slots);
    }

    public function index()
    {
        $user = Auth::guard('api')->user();
        $query = Appointment::with(['patient:id,name,phone', 'doctor.user:id,name', 'specialty:id,name']);

        if ($user->hasRole('doctor')) {
            $query->where('doctor_id', $user->doctor->id);
        } elseif ($user->hasRole('patient')) {
            $query->where('patient_id', $user->id);
        }

        return $this->success($query->orderBy('appointment_date', 'desc')->get());
    }

    public function store(Request $request)
    {
        $user = Auth::guard('api')->user();
        $data = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'specialty_id' => 'required|exists:specialties,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'patient_id' => 'nullable|exists:users,id',
        ]);

        if ($user->hasRole('patient')) {
            if ($user->isRestricted()) {
                return $this->error('????? ???? ?????? ???? ??????? ???? ??????? ?? ?????????', 403);
            }
            $patientId = $user->id;
            $status = 'pending';
        } else {
            if (empty($data['patient_id'])) {
                return $this->error('??? ????? ?????? ??? ????? ?? ??? ??????', 422);
            }
            $patientId = $data['patient_id'];
            $status = 'confirmed';
        }

        $doctor = Doctor::findOrFail($data['doctor_id']);
        $date = Carbon::parse($data['appointment_date']);
        $startTime = Carbon::parse($data['appointment_date'] . ' ' . $data['start_time']);
        $endTime = $startTime->copy()->addMinutes($doctor->visit_duration_minutes);

        if ($startTime->isPast()) {
            return $this->error('?? ???? ????? ?? ??? ????', 422);
        }

        $schedule = $doctor->schedules()->where('day_of_week', $date->dayOfWeek)->first();
        if (!$schedule  $startTime->format('H:i:s') < $schedule->start_time  $endTime->format('H:i:s') > $schedule->end_time) {
            return $this->error('????? ??????? ???? ???? ??????', 422);
        }

        return DB::transaction(function () use ($doctor, $patientId, $data, $startTime, $endTime, $status, $user) {
            $doctorConflict = Appointment::where('doctor_id', $doctor->id)
                ->where('appointment_date', $data['appointment_date'])
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->where('start_time', '<', $endTime->format('H:i:s'))
                ->where('end_time', '>', $startTime->format('H:i:s'))
                ->lockForUpdate()
                ->exists();

            if ($doctorConflict) {
                return $this->error('??? ?????? ????? ?????? ??? ??????', 409);
            }

            $patientConflict = Appointment::where('patient_id', $patientId)
                ->where('appointment_date', $data['appointment_date'])
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->where('start_time', '<', $endTime->format('H:i:s'))
                ->where('end_time', '>', $startTime->format('H:i:s'))
                ->lockForUpdate()
                ->exists();

            if ($patientConflict) {
                return $this->error('?????? ???? ???? ??? ?? ??? ??? ???????', 409);
            }

            $appointment = Appointment::create([
                'patient_id' => $patientId,
                'doctor_id' => $doctor->id,
                'specialty_id' => $data['specialty_id'],
                'appointment_date' => $data['appointment_date'],
                'start_time' => $startTime->format('H:i:s'),
                'end_time' => $endTime->format('H:i:s'),
                'status' => $status,
                'booked_by' => $user->id,
            ]);

            return $this->success($appointment, '?? ??? ?????? ?????', 201);
        });
    }

    public function confirm(Appointment $appointment)
    {
        if ($appointment->status !== 'pending') {
            return $this->error('???? ????? ???????? ??????? ???', 422);
        }
        $appointment->update(['status' => 'confirmed']);
        return $this->success($appointment, '?? ????? ??????');
    }

    public function cancel(Appointment $appointment)
    {
        $user = Auth::guard('api')->user();

        if (!in_array($appointment->status, ['pending', 'confirmed'])) {
            return $this->error('?? ???? ????? ??? ?????? ?? ????? ???????', 422);
        }

        if ($user->hasRole('patient')) {
            if ($appointment->patient_id !== $user->id) {
                return $this->error('??? ???? ?????? ?????? ??? ??????', 403);
            }
            $appointmentDateTime = Carbon::parse($appointment->appointment_date . ' ' . $appointment->start_time);
            if (now()->diffInHours($appointmentDateTime, false) < 6) {
                return $this->error('?? ???? ????? ?????? ??? ??? ?? 6 ?????? ???? ??????? ?? ?????????', 422);
            }
        }

        $appointment->update(['status' => 'cancelled']);
        return $this->success($appointment, '?? ????? ?????? ?????');
    }

    public function arrive(Appointment $appointment)
    {
        if ($appointment->status !== 'confirmed') {
            return $this->error('??? ?? ???? ?????? ?????? ?????? ??????', 422);
        }
        $appointment->update(['status' => 'arrived']);
        return $this->success($appointment, '?? ????? ???? ??????');
    }

    public function noShow(Appointment $appointment)
    {
        $user = Auth::guard('api')->user();
        if ($user->hasRole('doctor') && $appointment->doctor_id !== $user->doctor->id) {
            return $this->error('?? ????? ????? ???? ?? ????', 403);
        }

        if ($appointment->status !== 'confirmed') {
            return $this->error('???? ????? ?????? ???????? ??????? ???', 422);
        }

        $appointment->update(['status' => 'no_show']);

        $recentNoShows = Appointment::where('patient_id', $appointment->patient_id)
            ->where('status', 'no_show')
            ->where('appointment_date', '>=', now()->subDays(60)->toDateString())
            ->count();

        if ($recentNoShows >= 2) {
            User::where('id', $appointment->patient_id)->update([
                'restricted_until' => now()->addDays(14),
            ]);
        }

        return $this->success($appointment, '?? ????? ???? ??????');
    }
}
