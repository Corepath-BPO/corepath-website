/**
 * A shift as the correction form needs it: the id it belongs to, the day, and
 * the four punches in 24-hour form so the inputs can be prefilled.
 *
 * Null shift, rather than a shape of nulls, is how "this day was never punched
 * at all" is expressed — see AttendanceCorrectionDialog.
 */
export type CorrectableShift = {
    id: number;
    work_date: string;
    clock_in_time: string | null;
    meal_break_start_time: string | null;
    meal_break_end_time: string | null;
    clock_out_time: string | null;
};
