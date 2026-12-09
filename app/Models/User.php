<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements JWTSubject
{
    use Notifiable, HasRoles;

    protected $fillable = ['name', 'email', 'password', 'phone', 'restricted_until'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['password' => 'hashed', 'restricted_until' => 'datetime'];

    public function getJWTIdentifier() { return $this->getKey(); }
    public function getJWTCustomClaims() { return []; }

    public function doctor() { return $this->hasOne(Doctor::class); }
    public function appointments() { return $this->hasMany(Appointment::class, 'patient_id'); }
    public function isRestricted(): bool {
        return $this->restricted_until && $this->restricted_until->isFuture();
    }
}
