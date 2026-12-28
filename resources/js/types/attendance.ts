/** The rest break punches as dates and 24-hour times: TimeEntry::editorValues(). */
export type RestBreakValues = {
    morning_break_start_date: string | null;
    morning_break_start_time: string | null;
    morning_break_end_date: string | null;
    morning_break_end_time: string | null;
    afternoon_break_start_date: string | null;
    afternoon_break_start_time: string | null;
    afternoon_break_end_date: string | null;
    afternoon_break_end_time: string | null;
};

/** A paid rest break as the time clock card offers it. */
export type RestBreakOption = {
    key: string;
    label: string;
    /** "10:00 AM – 10:15 AM", or null when it has not been taken. */
    span: string | null;
    active: boolean;
    /** Server time in ms the break can first be started; null when unbounded. */
    opens_at: number | null;
    /** Server time in ms from which it can no longer be started. */
    closes_at: number | null;
};

/**
 * A shift as the correction form needs it: the id it belongs to, the day, and
 * its punches as dates and 24-hour times so the inputs can be prefilled.
 *
 * Null shift, rather than a shape of nulls, is how "this day was never punched
 * at all" is expressed — see AttendanceCorrectionDialog.
 */
export type CorrectableShift = RestBreakValues & {
    id: number;
    work_date: string;
    clock_in_time: string | null;
    meal_break_start_time: string | null;
    meal_break_end_time: string | null;
    clock_out_time: string | null;
    clock_in_date: string | null;
    meal_break_start_date: string | null;
    meal_break_end_date: string | null;
    clock_out_date: string | null;
};
