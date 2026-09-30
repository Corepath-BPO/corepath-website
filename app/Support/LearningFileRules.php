<?php

namespace App\Support;

/**
 * What a learning material's upload may be, shared by the create form and
 * the edit page's file picker.
 *
 * 20 MB sits under the server's 24 MB upload_max_filesize, so an oversized
 * file fails here with advice rather than as a blank server error.
 */
final class LearningFileRules
{
    /**
     * The types a material's file may be. The size cap stays written out in
     * each request's rules, where tests/Feature/UploadLimitsTest can read it
     * and check it against the server's upload limits.
     */
    public const MIMES = 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,webp,mp4';

    /**
     * @return array<string, string>
     */
    public static function messages(string $attribute): array
    {
        return [
            "{$attribute}.max" => __('This file is over 20 MB. Save it to OneDrive or Google Drive and add the share link under Links instead.'),
            "{$attribute}.mimes" => __('This type of file cannot be uploaded. Use PDF, Word, Excel, PowerPoint, an image or MP4, or add it as a link.'),
        ];
    }
}
