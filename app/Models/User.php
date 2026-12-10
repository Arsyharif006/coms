<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function hasRole($roleNames): bool
    {
        if (is_string($roleNames)) {
            $roleNames = [$roleNames];
        }

        // Pakai koleksi relasi yang sudah dimuat sekali per request (bukan query baru tiap pemanggilan)
        return $this->roles->contains(fn ($role) => in_array($role->name, $roleNames, true));
    }

    public function hasPermission($perm): bool
    {
        foreach ($this->roles as $role) {
            if ($role->hasPermission($perm)) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Nama role utama pengguna (role pertama yang terpasang).
     */
    public function getPrimaryRoleName(): string
    {
        return $this->roles->first()->name ?? 'staff';
    }
}
