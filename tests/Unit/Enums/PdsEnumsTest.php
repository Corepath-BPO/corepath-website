<?php

use App\Enums\AppointmentStatus;
use App\Enums\DocumentCategory;
use App\Enums\EducationLevel;
use App\Enums\LdType;

it('exposes labels and backed values for pds enums', function (): void {
    expect(EducationLevel::College->value)->toBe('college')
        ->and(EducationLevel::College->label())->toBe('College')
        ->and(LdType::Managerial->label())->toBe('Managerial')
        ->and(AppointmentStatus::JobOrder->value)->toBe('job_order')
        ->and(DocumentCategory::Diploma->label())->toBe('Diploma')
        ->and(count(EducationLevel::cases()))->toBe(5);
});
