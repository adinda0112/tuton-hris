<?php

namespace App\Http\Controllers;

use App\Models\AttendanceSetting;
use App\Models\AuditLog;
use App\Models\WorkShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceSettingController extends Controller
{
    public function edit()
    {
        return view('office.settings', [
            'settings' => AttendanceSetting::with('defaultShift')->findOrFail(1),
            'shifts' => WorkShift::where('is_active', true)->orderBy('name')->get(),
            'days' => AttendanceSetting::DAYS,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'application_name' => ['required', 'string', 'max:120'],
            'working_days' => ['required', 'array', 'min:1'],
            'working_days.*' => ['integer', 'distinct', 'between:1,7'],
            'default_shift_id' => ['required', 'integer', Rule::exists('work_shifts', 'id')],
            'attendance_methods' => ['required', 'array', 'min:1'],
            'attendance_methods.*' => ['distinct', Rule::in(['mobile', 'kiosk'])],
            'location_validation' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $settings = AttendanceSetting::lockForUpdate()->findOrFail(1);
            if (! WorkShift::lockForUpdate()->findOrFail($data['default_shift_id'])->is_active) {
                throw ValidationException::withMessages(['default_shift_id' => 'Pilih shift yang aktif.']);
            }
            $data['working_days'] = collect($data['working_days'])->map(fn ($day) => (int) $day)->sort()->values()->all();
            $settings->fill($data)->save();
            if ($settings->wasChanged()) {
                AuditLog::record($request->user(), 'settings.updated', $settings);
            }
        }, 3);

        return back()->with('status', 'Pengaturan perusahaan berhasil disimpan.');
    }
}
