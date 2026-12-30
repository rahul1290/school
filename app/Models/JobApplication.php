<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'vacancy_id',
        'applied_position',
        'applicant_name',
        'email',
        'phone',
        'qualification',
        'experience_years',
        'current_address',
        'cover_note',
        'resume_path',
        'status',
        'admin_remarks',
    ];

    protected $casts = [
        'vacancy_id' => 'integer',
    ];

    public function vacancy()
    {
        return $this->belongsTo(Vacancy::class);
    }
}
