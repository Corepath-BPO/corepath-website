<?php

namespace App\Models;

use Database\Factories\ConsultationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'email',
    'phone',
    'company',
    'position_wanted',
    'message',
    'status',
    'ip_address',
    'user_agent',
    'read_at',
])]
class Consultation extends Model
{
    /** @use HasFactory<ConsultationFactory> */
    use HasFactory;

    /**
     * These were called contact requests until the queue was renamed to match
     * what they actually are: clients asking for a consultation. Only the name
     * changed, so the table keeps holding the submissions it always has --
     * renaming it would buy nothing and rewrite live records to get it.
     *
     * @var string
     */
    protected $table = 'contact_requests';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }
}
