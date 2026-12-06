<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // role/status sengaja tidak mass-assignable: pendaftar selalu menjadi user aktif.
    protected $fillable = ['name', 'email', 'password', 'bio', 'visibility'];

    // Laravel menyembunyikan atribut ini saat model diubah menjadi JSON.
    protected $hidden = ['password', 'remember_token', 'email', 'avatar_path'];

    // Akun yang baru mendaftar dimulai sebagai pengguna biasa dengan profil privat.
    protected $attributes = ['role' => 'user', 'status' => 'active', 'visibility' => 'private', 'bio' => ''];

    // Cast hashed menyimpan kata sandi sebagai hash saat User dibuat atau diperbarui.
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }
}
