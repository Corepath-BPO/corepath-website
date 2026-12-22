<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Semi-Annual Appraisal Weighting
    |--------------------------------------------------------------------------
    |
    | How a half-year appraisal splits, as on COS's review form: Performance
    | (the monthly KPI results already recorded for that half) at 75%, and
    | the Core Competencies at 25%. Since the form's 22 Dec 2026 revision the
    | competency part is the supervisor's ratings alone: the employee still
    | self-assesses, beside them, but that no longer counts. The two weights
    | should total 100.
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
    | What a percentage is called, best first. The form prints whole
    | percentages against whole-number ranges ("86-90% Satisfactory",
    | "91%-95% Very Satisfactory"), so a score is rounded to the whole percent
    | first and takes the first band whose "min" that reaches: 90.4% reads 90
    | and is Satisfactory, 90.5% reads 91 and is Very Satisfactory.
    |
    | Only the Satisfactory and Very Satisfactory ranges are on the form.
    | Outstanding from 96 and Requires Improvement from 76 follow from them
    | and from the earlier form's 75% Unsatisfactory; HR has not confirmed
    | either.
    |
    | The description is the paragraph printed beside the overall rating.
    | Satisfactory's is the form's; the rest were written to match.
    |
    */

    'bands' => [
        [
            'min' => 96,
            'label' => 'Outstanding',
            'tone' => 'good',
            'description' => 'Performance consistently far exceeded expectations in all essential areas of responsibility, and the quality of work overall was excellent. All critical goals were met or exceeded.',
        ],
        [
            'min' => 91,
            'label' => 'Very Satisfactory',
            'tone' => 'good',
            'description' => 'Performance consistently exceeded expectations in essential areas of responsibility, and the quality of work overall was very good. The critical goals were met.',
        ],
        [
            'min' => 86,
            'label' => 'Satisfactory',
            'tone' => 'good',
            'description' => 'Frequently exceeds established standards and expectations. Demonstrates strong competence, reliability, initiative, and accountability, with only minimal areas requiring improvement.',
        ],
        [
            'min' => 76,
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

    /*
    |--------------------------------------------------------------------------
    | Professional Levels
    |--------------------------------------------------------------------------
    |
    | The 1-5 scale both sides of the form share. On the Performance side
    | each rating is described by its level's markers ("Develops SOPs,
    | Coaches others, ..."); on the Development side the average of the nine
    | ratings, rounded, names the employee's level -- the form's 3.89 reads
    | 4, Subject Matter Expert.
    |
    | The markers are the form's, word for word. Only levels 3 and 4 are named
    | on it; 1, 2 and 5 stay null until HR names them, and read "Level 1" and
    | so on until then.
    |
    */

    'professional_levels' => [
        1 => [
            'name' => null,
            'markers' => ['Meets basic KPIs', 'Requires normal supervision', 'Demonstrates reliable attendance', 'Demonstrates core values'],
        ],
        2 => [
            'name' => null,
            'markers' => ['Consistently meets KPIs', 'Requires minimal supervision', 'Handles routine problems independently', 'Demonstrates strong client communication', 'Demonstrates reliability'],
        ],
        3 => [
            'name' => 'Advanced',
            'markers' => ['Handles escalations', 'Solves non-routine problems', 'Improves processes', 'Can train new employees', 'Demonstrates strong judgment', 'Can function as backup for critical processes'],
        ],
        4 => [
            'name' => 'Subject Matter Expert',
            'markers' => ['Develops SOPs', 'Coaches others', 'Conducts knowledge sharing', 'Performs quality reviews', 'Leads improvement initiatives', 'Becomes backup for critical client functions'],
        ],
        5 => [
            'name' => null,
            'markers' => ['Leads projects', 'Supervises/coaches others', 'Owns KPIs', 'Leads process improvements', 'Supports client relationship', 'Develops successors'],
        ],
    ],

];
