<?php

namespace App\Models\Frontend;

use App\Notifications\Frontend\ResetPasswordNotification;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class FrontendUser extends Authenticatable
{
    use Notifiable;

    protected $table = 'frontend_users';

    protected $fillable = ['customer_id', 'name', 'email', 'password', 'is_active', 'phone', 'birth_date', 'address', 'biography', 'shipping_address', 'shipping_address_line', 'shipping_province_code', 'shipping_district_code', 'shipping_subdistrict_code', 'shipping_postal_code'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'is_active' => 'boolean'];

    public function isBusiness(): bool { return $this->account_type === 'b2b'; }

    public function sendPasswordResetNotification($token): void
    {
        if (!$this->isBusiness()) $this->notify(new ResetPasswordNotification($token));
    }
}
