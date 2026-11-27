<?php

namespace App\Services;

class AttendanceDemo
{
    public function enabled(): bool
    {
        return app()->environment(['local', 'testing'])
            && config('attendance.demo') === true
            && config('database.default') === 'sqlite'
            && str_ends_with(str_replace('\\', '/', (string) config('database.connections.sqlite.database')), '/tuton-attendance-demo.sqlite')
            && ! config('database.connections.sqlite.url');
    }
}
