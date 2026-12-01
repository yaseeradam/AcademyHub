<?php

namespace App\Observers;

use App\Models\AttendanceMark;

class AttendanceMarkObserver
{
    /**
     * Listen to the saved event of AttendanceMark.
     *
     * @param AttendanceMark $mark
     * @return void
     */
    public function saved(AttendanceMark $mark): void
    {
        if ($mark->student_id) {
            \App\Support\StudentPerformanceService::clearCache($mark->student_id);
        }
    }

    /**
     * Listen to the deleted event of AttendanceMark.
     *
     * @param AttendanceMark $mark
     * @return void
     */
    public function deleted(AttendanceMark $mark): void
    {
        if ($mark->student_id) {
            \App\Support\StudentPerformanceService::clearCache($mark->student_id);
        }
    }
}
