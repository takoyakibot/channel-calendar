<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'avatar_url',
        'preferences',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'anthropic_api_key',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_admin' => 'boolean',
        'is_banned' => 'boolean',
        'preferences' => 'array',
        // The user's own Claude API key (schedule import); never sent to the browser.
        'anthropic_api_key' => 'encrypted',
    ];

    /**
     * The user's Claude API key, or null when none is stored or it can no longer be
     * decrypted (APP_KEY rotated): then the page offers to register it again
     * instead of failing.
     */
    public function anthropicApiKey(): ?string
    {
        try {
            return $this->anthropic_api_key;
        } catch (DecryptException) {
            return null;
        }
    }
}
