<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MedicalRecordController extends Controller
{
    use ApiResponse;

    public function show(Appointment $appointment)
    {
        $user = Auth::guard('api')->user();

        if ($user->hasRole('doctor') && $appointment->doctor_id !== $user->doctor->id) {
            return $this->error('??? ???? ?????? ??????? ??? ??? ?????', 403);
        }

        if ($user->hasRole('patient')) {
            if ($appointment->patient_id !== $user->id || $appointment->status !== 'completed') {
                return $this->error('????? ??????? ??? ????? ????? ???????? ???????? ???', 403);
            }
        }

        if (!$appointment->medicalRecord) {
            return $this->error('?? ???? ??? ??? ???? ?????? ???', 404);
        }

        return $this->success($appointment->medicalRecord);
    }

    public function storeOrUpdate(Request $request, Appointment $appointment)
    {
        $user = Auth::guard('api')->user();

        if ($appointment->doctor_id !== $user->doctor->id) {
            return $this->error('?? ????? ????? ????? ????? ???? ???', 403);
        }

        if (!in_array($appointment->status, ['arrived', 'completed'])) {
            return $this->error('?? ???? ????? ??? ??? ??? ????? ???? ??????', 422);
        }

        $data = $request->validate([
            'diagnosis' => 'required|string',
            'prescription' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $record = MedicalRecord::updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'doctor_id' => $user->doctor->id,
                'diagnosis' => $data['diagnosis'],
                'prescription' => $data['prescription'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]
        );

        if ($appointment->status === 'arrived') {
            $appointment->update(['status' => 'completed']);
        }

        return $this->success($record, '?? ??? ????? ????? ?????');
    }
}
