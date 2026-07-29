<?php

namespace App\Models;

use Database\Factories\PartnerLogoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'logo_path',
    'website_url',
    'is_active',
])]
class PartnerLogo extends Model
{
    /** @use HasFactory<PartnerLogoFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
