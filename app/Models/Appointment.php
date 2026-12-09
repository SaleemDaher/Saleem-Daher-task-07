<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'patient_id', 'doctor_id', 'specialty_id',
        'appointment_date', 'start_time', 'end_time', 'status', 'booked_by'
    ];
    public function patient() { return $this->belongsTo(User::class, 'patient_id'); }
    public function doctor() { return $this->belongsTo(Doctor::class); }
    public function specialty() { return $this->belongsTo(Specialty::class); }
    public function bookedBy() { return $this->belongsTo(User::class, 'booked_by'); }
    public function medicalRecord() { return $this->hasOne(MedicalRecord::class); }
}
