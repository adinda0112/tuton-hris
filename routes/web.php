<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceSettingController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\EmployeeDashboardController;
use App\Http\Controllers\OfficeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WorkMasterController;
use App\Http\Controllers\WorkScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::prefix('kiosk')->name('kiosk.')->middleware(\App\Http\Middleware\EnsureKioskDemo::class)->group(function () {
    Route::get('pair', [\App\Http\Controllers\KioskController::class,'pair'])->name('pair');
    Route::post('pair', [\App\Http\Controllers\KioskController::class,'authenticate'])->middleware('throttle:5,1')->name('authenticate');
    Route::middleware(\App\Http\Middleware\AuthenticateKiosk::class)->group(function () {
        Route::get('/', [\App\Http\Controllers\KioskController::class,'preview'])->name('preview');
        Route::get('health', [\App\Http\Controllers\KioskController::class,'health'])->middleware('throttle:20,1')->name('health');
        Route::post('attendance-demo', \App\Http\Controllers\DemoAttendanceController::class)
            ->middleware('throttle:8,1')->name('attendance.demo');
        Route::post('vision-fixture', [\App\Http\Controllers\FixtureVisionController::class, 'run'])
            ->middleware('throttle:4,1')->name('fixture.run');
        Route::post('disconnect', [\App\Http\Controllers\KioskController::class,'disconnect'])->name('disconnect');
    });
});

Route::pattern('schedule', '[0-9]+');

Route::middleware('auth')->group(function () {

    Route::get('/local/camera', [\App\Http\Controllers\CameraController::class, 'index'])->middleware('can:access-office')->name('camera.index');
    Route::get('/local/camera/health', [\App\Http\Controllers\CameraController::class, 'health'])->middleware('can:access-office');
    Route::get('/dashboard', function () {
        return match (auth()->user()->role) {
            'owner', 'office' => redirect()->route('office.dashboard'),
            'employee' => redirect()->route('employee.dashboard'),
            default => abort(403),
        };
    })->name('dashboard');

    Route::prefix('office')->name('office.')->middleware('can:access-office')->group(function () {
        Route::get('biometrics', [\App\Http\Controllers\BiometricEnrollmentController::class, 'index'])->name('biometrics.index');
        Route::put('biometrics/{employee}', [\App\Http\Controllers\BiometricEnrollmentController::class, 'update'])->whereNumber('employee')->middleware('throttle:20,1')->name('biometrics.update');
        Route::get('dashboard', [OfficeController::class, 'dashboard'])->name('dashboard');
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('attendance/{schedule}', [AttendanceController::class, 'show'])->name('attendance.show');
        Route::post('attendance/{schedule}/corrections', [AttendanceController::class, 'correction'])->name('attendance.correction');
        Route::post('attendance/{schedule}/corrections/{correction}/review', [AttendanceController::class, 'review'])
            ->middleware('can:review-attendance')->whereNumber('correction')->name('attendance.review');
        Route::resource('accounts', AccountController::class)->only(['index', 'create', 'store', 'edit', 'update']);
        Route::put('accounts/{account}/password', [AccountController::class, 'reset'])->name('accounts.reset');
        Route::resource('schedules', WorkScheduleController::class)->only(['index', 'create', 'store']);
        Route::middleware('can:access-owner')->group(function () {
            Route::get('kiosks', [\App\Http\Controllers\KioskDeviceController::class,'index'])->name('kiosks.index');
            Route::post('kiosks', [\App\Http\Controllers\KioskDeviceController::class,'store'])->name('kiosks.store');
            Route::put('kiosks/{device}', [\App\Http\Controllers\KioskDeviceController::class,'update'])->whereNumber('device')->name('kiosks.update');
            Route::get('settings', [AttendanceSettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [AttendanceSettingController::class, 'update'])->name('settings.update');
            Route::get('audit', AuditLogController::class)->name('audit.index');
        });

        foreach (['locations', 'shifts'] as $section) {
            Route::get($section, [WorkMasterController::class, 'index'])->name($section.'.index');
            Route::get($section.'/create', [WorkMasterController::class, 'form'])->name($section.'.create');
            Route::post($section, [WorkMasterController::class, 'save'])->name($section.'.store');
            Route::get($section.'/{record}/edit', [WorkMasterController::class, 'form'])->whereNumber('record')->name($section.'.edit');
            Route::put($section.'/{record}', [WorkMasterController::class, 'save'])->whereNumber('record')->name($section.'.update');
        }

        foreach (['departments', 'positions', 'employees'] as $section) {
            Route::get($section, [OfficeController::class, 'index'])->defaults('section', $section)->name($section.'.index');
            Route::get($section.'/create', [OfficeController::class, 'form'])->defaults('section', $section)->name($section.'.create');
            Route::post($section, [OfficeController::class, 'save'])->defaults('section', $section)->name($section.'.store');
            Route::get($section.'/{id}/edit', [OfficeController::class, 'form'])->whereNumber('id')->defaults('section', $section)->name($section.'.edit');
            Route::put($section.'/{id}', [OfficeController::class, 'save'])->whereNumber('id')->defaults('section', $section)->name($section.'.update');
        }
    });

    Route::post('/employee/attendance-demo', \App\Http\Controllers\DemoAttendanceController::class)
        ->middleware(['can:access-employee', 'throttle:8,1'])->name('employee.attendance.demo');
    Route::get('/employee/dashboard', EmployeeDashboardController::class)->middleware('can:access-employee')
      ->name('employee.dashboard');
    Route::get('/employee/camera/health', [\App\Http\Controllers\CameraController::class, 'health'])
        ->middleware('can:access-employee')->name('employee.camera.health');
    Route::get('/employee/camera/health', [\App\Http\Controllers\CameraController::class, 'health'])
        ->middleware('can:access-employee')->name('employee.camera.health');
    Route::get('/employee/schedule', [WorkScheduleController::class, 'employee'])
        ->middleware('can:access-employee')->name('employee.schedule');

    Route::prefix('employee/attendance')->name('employee.attendance.')->middleware('can:access-employee')->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::get('{schedule}', [AttendanceController::class, 'show'])->name('show');
        Route::post('{schedule}/corrections', [AttendanceController::class, 'correction'])->name('correction');
    });

    Route::prefix('office/payroll')->middleware([\App\Http\Middleware\PayrollResponse::class,'can:access-payroll'])
        ->controller(\App\Http\Controllers\PayrollController::class)->group(function () {
            Route::get('/', 'index')->name('office.payroll');
            Route::get('/create', 'create')->name('office.payroll.create');
            Route::post('/', 'store')->name('office.payroll.store');
            Route::get('/settings', 'settings')->name('office.payroll.settings');
            Route::post('/components/{component?}', 'component')->whereNumber('component')->name('office.payroll.component');
            Route::post('/rates', 'rate')->name('office.payroll.rate');
            Route::get('/{period}', 'period')->whereNumber('period')->name('office.payroll.period');
            Route::post('/{period}/change', 'change')->whereNumber('period')->name('office.payroll.change');
            Route::post('/{period}/adjust', 'adjust')->whereNumber('period')->name('office.payroll.adjust');
            Route::get('/{period}/entry/{entry}', 'entry')->whereNumber(['period','entry'])->name('office.payroll.entry');
            Route::post('/{period}/export/{format}/{entry?}', 'export')->whereNumber(['period','entry'])
                ->whereIn('format',['csv','pdf'])->middleware('throttle:10,1')->name('office.payroll.export');
        });

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
});

Route::middleware('auth')->group(function () {
    foreach (['employee' => 'access-employee', 'office' => 'access-office'] as $context => $gate) {
        Route::get("$context/vision-fixture", [\App\Http\Controllers\FixtureVisionController::class, 'show'])
            ->middleware("can:$gate")->name("$context.vision-fixture");
        Route::post("$context/vision-fixture", [\App\Http\Controllers\FixtureVisionController::class, 'run'])
            ->middleware(["can:$gate", 'throttle:4,1'])->name("$context.vision-fixture.run");
    }
});
foreach (['office'=>'access-office','employee'=>'access-employee'] as $scope=>$gate) {
    Route::prefix($scope.'/work-requests')->name($scope.'.work-requests.')
        ->middleware(['auth','can:'.$gate])->controller(\App\Http\Controllers\WorkRequestController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{record}', 'show')->whereNumber('record')->name('show');
            Route::get('/{record}/attachment', 'attachment')->whereNumber('record')->name('attachment');
            Route::post('/{record}/decide', 'decide')->whereNumber('record')->name('decide');
        });
}
Route::prefix('office/work-request-settings')->name('office.work-requests.')
    ->middleware(['auth','can:access-owner'])->controller(\App\Http\Controllers\WorkRequestController::class)->group(function () {
        Route::get('/', 'settings')->name('settings');
        Route::post('/type/{type?}', 'type')->whereNumber('type')->name('type');
        Route::post('/adjust', 'adjust')->name('adjust');
        Route::post('/reviewer', 'reviewer')->name('reviewer');
    });
Route::middleware(['auth','can:access-office'])->group(function () {
    Route::get('/office/reports', \App\Http\Controllers\ReportController::class)->name('office.reports');
    Route::post('/office/reports/export', \App\Http\Controllers\ReportController::class)->middleware('throttle:6,1')->name('office.reports.export');
});
require __DIR__.'/auth.php';
