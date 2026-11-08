<?php

namespace App\Policies;

use App\Models\Sheet;
use App\Models\User;

class SheetPolicy
{
    /**
     * Every teacher and administrator can open any student's sheet. Only administrators can change
     * which teacher is responsible for the student (see AdminController / UpdateStudentTeacherRequest).
     */
    public function view(User $user, Sheet $sheet): bool
    {
        return true;
    }
}
