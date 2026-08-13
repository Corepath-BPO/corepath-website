<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Semi-Annual Appraisal Weighting
    |--------------------------------------------------------------------------
    |
    | How a half-year appraisal splits between the two things it measures: the
    | monthly KPI results already recorded for that half, and the competencies
    | rated on the appraisal itself. The two should total 100.
    |
    | Changing these affects appraisals opened from then on. The split actually
    | used is stamped on every evaluation, so an appraisal somebody has already
    | acknowledged is never restated by an edit made here.
    |
    */

    'kpi_weight' => 60,

    'competency_weight' => 40,

];
