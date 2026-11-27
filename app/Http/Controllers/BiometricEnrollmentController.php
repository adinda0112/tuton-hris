<?php
namespace App\Http\Controllers;
use App\Models\{AuditLog, BiometricEnrollment, Employee, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class BiometricEnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $employees = Employee::with('position.department')->when($data['q'] ?? null, fn ($q, $v) =>
            $q->where(fn ($q) => $q->where('name', 'like', "%{$v}%")->orWhere('employee_number', 'like', "%{$v}%")))
            ->orderBy('name')->paginate(15)->withQueryString();
        $enrollments = BiometricEnrollment::whereIn('employee_id', $employees->pluck('id'))->get()->keyBy('employee_id');
        return response()->view('biometrics.index', compact('employees', 'enrollments'))->header('Cache-Control', 'private, no-store');
    }
    public function update(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['request', 'revoke'])],
            'confirmed' => ['accepted'],
            'payload' => ['prohibited'], 'template' => ['prohibited'], 'status' => ['prohibited'],
            'model_version' => ['prohibited'],
        ]);
        DB::transaction(function () use ($request, $employee, $data) {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $actor = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->canSignIn() && in_array($actor->role, ['owner', 'office'], true)
                && $actor->session_version === $request->user()->session_version, 403);
            $enrollment = BiometricEnrollment::where('employee_id', $employee->id)->lockForUpdate()->first();
            if ($data['action'] === 'request') {
                if (! $employee->is_active || ($enrollment && $enrollment->status !== 'revoked')) {
                    throw ValidationException::withMessages(['action' => 'Karyawan harus aktif dan belum memiliki permohonan aktif.']);
                }
                $enrollment ??= new BiometricEnrollment(['employee_id' => $employee->id]);
                $enrollment->fill(['status' => 'pending', 'operator_id' => $actor->id, 'model_version' => null, 'enrolled_at' => null, 'revoked_at' => null])->save();
            } else {
                if (! $enrollment || $enrollment->status === 'revoked') {
                    throw ValidationException::withMessages(['action' => 'Tidak ada enrollment yang dapat dicabut.']);
                }
                $enrollment->update(['status' => 'revoked', 'revoked_at' => now(), 'operator_id' => $actor->id]);
                DB::table('verification_transactions')->where('enrollment_id', $enrollment->id)->where('status', 'pending')->update(['status' => 'rejected', 'updated_at' => now()]);
            }
            AuditLog::record($actor, 'biometric.'.$data['action'], $enrollment);
        });
        return back()->with('status', 'Status diperbarui. Pengumpulan wajah dan aktivasi tetap terkunci.');
    }
}
