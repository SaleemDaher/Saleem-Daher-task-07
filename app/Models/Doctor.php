<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    protected $fillable = ['user_id', 'bio', 'visit_duration_minutes'];
    public function user() { return $this->belongsTo(User::class); }
    public function specialties() { return $this->belongsToMany(Specialty::class, 'doctor_specialty'); }
    public function schedules() { return $this->hasMany(DoctorSchedule::class); }
    public function appointments() { return $this->hasMany(Appointment::class); }
}
