<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    // define column name
    protected $fillable = ['user_id', 'phone', 'address', 'bio', 'first_name', 'last_name', 'summary', 'image'];

    // untuk melakukan update field created_at dan updated_at secara otomatis
    public $timestamps = true;

    /** -----Relationship----- */
    /**
     * ini untuk menghubungkan model Profile dengan Model User
     */
    public function user()
    {
        return $this->belongsTo('App\Models\User');
    }
}