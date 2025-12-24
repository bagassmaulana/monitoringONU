<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use App\Models\GenieacsDevice;


class Customer extends Model
{
    use HasFactory, Notifiable;

    protected $table = 'customers';
    protected $fillable = [
        'name','email','no_telepon','alamat','paket','status','device_id',
    ];

    public function device()
    {
        return $this->belongsTo(GenieacsDevice::class, 'device_id');
    }
}

