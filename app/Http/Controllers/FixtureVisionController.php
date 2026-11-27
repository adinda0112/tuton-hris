<?php

namespace App\Http\Controllers;

use App\Services\AttendanceDemo;
use App\Services\FixtureVision;
use Illuminate\Http\Request;

class FixtureVisionController extends Controller
{
    public function show(FixtureVision $vision)
    {
        abort_unless(app(AttendanceDemo::class)->enabled(), 404);

        return response()->view('biometrics.fixture', [
            'available' => $vision->available(),
            'employee' => request()->routeIs('employee.*'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function run(Request $request, FixtureVision $vision)
    {
        abort_unless(app(AttendanceDemo::class)->enabled(), 404);

        $request->validate([
            'action' => ['required', $request->routeIs('office.*') ? 'in:enroll,check_in,check_out' : 'in:check_in,check_out'],
            'image' => ['prohibited'],
            'template' => ['prohibited'],
            'verified' => ['prohibited'],
        ]);

        return back()->with('status', match ($vision->evaluate()) {
            'complete' => 'Model selesai memproses fixture sintetis. Identitas belum diverifikasi dan absensi tidak dicatat.',
            'busy' => 'Runner sedang memproses fixture lain. Silakan coba lagi.',
            'failed' => 'Pemrosesan gagal. Periksa runtime, checksum model atau timeout pada server demo.',
            default => 'Runner computer vision belum tersedia pada server demo.',
        });
    }
}