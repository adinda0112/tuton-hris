<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkMasterRequest;
use App\Models\AttendanceSetting;
use App\Models\AuditLog;
use App\Models\WorkLocation;
use App\Models\WorkShift;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkMasterController extends Controller
{
    public function index(Request $request)
    {
        [$model, $label, $prefix] = $this->resource($request);
        $search = $request->string('q')->limit(120)->toString();
        $status = $request->string('status')->toString();
        $records = $model::withCount('schedules')
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

        return view('office.work-master.index', compact('label', 'prefix', 'records', 'search', 'status'));
    }

    public function form(Request $request)
    {
        [$model, $label, $prefix] = $this->resource($request);
        $id = $request->route('record');
        $record = $id ? $model::findOrFail($id) : new $model;
        $location = $record instanceof WorkLocation;
        $types = WorkLocation::TYPES;

        return view('office.work-master.form', compact('label', 'prefix', 'record', 'location', 'types'));
    }

    public function save(WorkMasterRequest $request)
    {
        [$model, $label, $prefix] = $this->resource($request);
        $data = $request->validated();
        $id = $request->route('record');

        DB::transaction(function () use ($request, $model, $id, $data) {
            if ($model === WorkShift::class) {
                $settings = AttendanceSetting::lockForUpdate()->findOrFail(1);
                if ($id && (int) $id === $settings->default_shift_id && ! $data['is_active']) {
                    throw ValidationException::withMessages(['is_active' => 'Pilih shift default lain di Pengaturan sebelum menonaktifkan shift ini.']);
                }
                $data['is_overnight'] = $data['end_time'] < $data['start_time'];
            }

            /** @var Model $record */
            $record = $id ? $model::lockForUpdate()->findOrFail($id) : new $model;
            $record->fill($data)->save();

            if (! $id || $record->wasChanged()) {
                AuditLog::record($request->user(), $id ? 'configuration.updated' : 'configuration.created', $record);
            }
        }, 3);

        return redirect()->route($prefix.'.index')->with('status', "$label berhasil disimpan.");
    }

    private function resource(Request $request): array
    {
        return $request->routeIs('office.locations.*')
            ? [WorkLocation::class, 'Lokasi kerja', 'office.locations']
            : [WorkShift::class, 'Shift kerja', 'office.shifts'];
    }
}
