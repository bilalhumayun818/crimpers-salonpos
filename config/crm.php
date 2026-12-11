<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configurable Employee Types
    |--------------------------------------------------------------------------
    |
    | Used in Role creation (standalone and inline) and Employee create/edit.
    | Keys are stored in the database; values are displayed in the UI.
    |
    */
    'employee_types' => [
        'Employee' => 'Employee',
        'Worker' => 'Worker',
        'Senior' => 'Senior',
        'Student' => 'Student',
        'Sweeper' => 'Sweeper',
        'Full-time' => 'Full-time',
        'Part-time' => 'Part-time',
        'Contract' => 'Contract',
        'Intern' => 'Intern',
    ],
];
