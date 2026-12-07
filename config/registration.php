<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Registration codes
    |--------------------------------------------------------------------------
    | Each account type has its own code. Whoever registers must enter the code
    | that matches the account type they pick.
    |
    |   COUNCIL_REGISTRATION_CODE     -> Student Council accounts
    |   INSTRUCTOR_REGISTRATION_CODE  -> Instructor accounts
    |
    | If COUNCIL_REGISTRATION_CODE is empty, registration is disabled completely
    | (/register returns 404). If INSTRUCTOR_REGISTRATION_CODE is empty, or is the
    | same as the council code, the Instructor option is not offered.
    |
    | Keep both codes secret and different from each other.
    */

    'council_code' => env('COUNCIL_REGISTRATION_CODE'),

    'instructor_code' => env('INSTRUCTOR_REGISTRATION_CODE'),

];