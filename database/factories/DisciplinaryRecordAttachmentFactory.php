<?php

namespace Database\Factories;

use App\Models\DisciplinaryRecord;
use App\Models\DisciplinaryRecordAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DisciplinaryRecordAttachment>
 */
class DisciplinaryRecordAttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'disciplinary_record_id' => DisciplinaryRecord::factory(),
            'title' => 'Notice to Explain',
            'file_path' => 'disciplinary-records/'.fake()->uuid().'.pdf',
            'original_name' => 'nte-signed.pdf',
            'mime_type' => 'application/pdf',
            'size' => 24_576,
        ];
    }
}
