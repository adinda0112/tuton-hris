<?php
namespace App\Http\Controllers;
class CameraController extends Controller
{
    public function index()
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        return response()->view('camera.index')->withHeaders([
            'Permissions-Policy' => 'camera=(self), microphone=()',
            'Cache-Control' => 'private, no-store',
            'X-Frame-Options' => 'DENY',
        ]);
    }
    public function health()
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        return response()->noContent()->header('Cache-Control', 'no-store');
    }
}
