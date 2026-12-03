<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory,Notifiable;

    // role/status sengaja tidak mass-assignable: pendaftar selalu menjadi user aktif.
    protected $fillable = ['name', 'email', 'password', 'bio', 'visibility'];

    protected $hidden = ['password', 'remember_token', 'email'];

    protected $attributes = ['role' => 'user', 'status' => 'active', 'visibility' => 'private', 'bio' => ''];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }
}
