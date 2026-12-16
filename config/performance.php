<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Semi-Annual Appraisal Weighting
    |--------------------------------------------------------------------------
    |
    | How a half-year appraisal splits, as on COS's review form: Performance
    | (the monthly KPI results already recorded for that half) at 75%, and
    | Behavioral and Adaptability (the competencies) at 25%. The behavioural
    | part is the average of the employee's self-assessment and the
    | supervisor's. The two should total 100.
    |
    | Changing these affects appraisals released from then on. The split
    | actually used is stamped on every evaluation, so an appraisal somebody
    | has already acknowledged is never restated by an edit made here.
    |
    */

    'kpi_weight' => 75,

    'competency_weight' => 25,

    /*
    |--------------------------------------------------------------------------
    | Rating Bands
    |--------------------------------------------------------------------------
    |
    | What a percentage is called, best first. A score takes the first band
    | whose "min" it reaches. Requires Improvement starts just above 75% so
    | that 75% itself reads Unsatisfactory, as on the form, and the form's
    | 76.85% overall reads Requires Improvement.
    |
    | The description is the paragraph printed beside the overall rating.
    |
    */

    'bands' => [
        [
            'min' => 95,
            'label' => 'Outstanding',
            'tone' => 'good',
            'description' => 'Performance consistently far exceeded expectations in all essential areas of responsibility, and the quality of work overall was excellent. All critical goals were met or exceeded.',
        ],
        [
            'min' => 90,
            'label' => 'Very Satisfactory',
            'tone' => 'good',
            'description' => 'Performance consistently exceeded expectations in essential areas of responsibility, and the quality of work overall was very good. The critical goals were met.',
        ],
        [
            'min' => 85,
            'label' => 'Satisfactory',
            'tone' => 'good',
            'description' => 'Performance consistently met expectations in all essential areas of responsibility, and the quality of work overall was good. The critical goals were met.',
        ],
        [
            'min' => 75.01,
            'label' => 'Requires Improvement',
            'tone' => 'fair',
            'description' => 'Performance did not consistently meet expectations — performance failed to meet expectations in one or more essential areas of responsibility, and/or one or more of the critical goals were not met.',
        ],
        [
            'min' => 0,
            'label' => 'Unsatisfactory',
            'tone' => 'poor',
            'description' => 'Performance was consistently below expectations in most essential areas of responsibility, and/or reasonable progress toward the critical goals was not made. Significant improvement is needed.',
        ],
    ],

];
