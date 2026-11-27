<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Cache;
use Throwable;

class FixtureVision
{
    public function available(): bool
    {
        $python = config('vision.python');
        $models = config('vision.models');

        return app(AttendanceDemo::class)->enabled()
            && is_string($python) && is_file($python)
            && is_string($models) && is_file($models.'/yunet.onnx') && is_file($models.'/sface.onnx');
    }

    public function evaluate(): string
    {
        if (! $this->available()) {
            return 'unavailable';
        }

        $lock = Cache::store('file')->lock('tuton-fixture-vision', 30);
        try {
            if (! $lock->get()) {
                return 'busy';
            }
            $result = Process::timeout(12)->run([
                config('vision.python'),
                base_path('docs/vision-worker.py'),
                config('vision.models'),
            ]);

            return $result->successful() && json_decode(trim($result->output()), true) === ['version' => 1, 'status' => 'fixture-complete']
                ? 'complete'
                : 'failed';
        } catch (Throwable) {
            return 'failed';
        } finally {
            $lock->release();
        }
    }
}