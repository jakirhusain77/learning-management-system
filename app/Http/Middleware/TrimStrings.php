<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TrimStrings as Middleware;

class TrimStrings extends Middleware
{
    /**
     * The names of the attributes that should not be trimmed.
     *
     * @var array<int, string>
     */
    protected $except = [
        'current_password',
        'password',
        'password_confirmation',
        'data.*.options.*'
    ];


    protected function transform($key, $value)
    {
        // if (in_array($key, $this->except, true)) {
        //     return $value;
        // }
        foreach ($this->except as $pattern) {
            if (preg_match("/" . $pattern . "/", $key)) {
                return $value;
            }
        }

        return is_string($value) ? trim($value) : $value;
    }
}
