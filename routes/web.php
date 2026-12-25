<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevelopmentController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\KenaikanKelasController;
use App\Http\Controllers\OrangTuaController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherStudentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WaLogController;
use App\Http\Controllers\WaReminderController;

// Halaman utama
Route::get('/', function () {
    return redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| LOGIN
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

/*
|--------------------------------------------------------------------------
| WEBHOOK WHATSAPP (OPSIONAL)
|--------------------------------------------------------------------------
*/
// Route::post('/wa/webhook', [WaWebhookController::class, 'handle'])
//     ->name('wa.webhook');

/*
|--------------------------------------------------------------------------
| SEMUA PENGGUNA YANG SUDAH LOGIN
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // PROFIL SAYA
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'updateIdentity'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    /*
    |--------------------------------------------------------------------------
    | ADMIN
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {

        // REKAPAN PENILAIAN
        Route::get('/rekap', [RekapController::class, 'index'])->name('rekap.index');

        Route::resource('users', UserController::class);
        Route::resource('gurus', GuruController::class);
        Route::resource('orang-tua', OrangTuaController::class)
            ->parameters(['orang-tua' => 'orangTua']);
        Route::resource('students', StudentController::class);
        Route::resource('classrooms', ClassroomController::class);
        Route::resource('subjects', SubjectController::class);

        // PENUGASAN GURU (form tambah ada di halaman daftar)
        Route::prefix('penugasan')->name('assignments.')->group(function () {
            Route::get('/', [AssignmentController::class, 'index'])->name('index');
            Route::post('/', [AssignmentController::class, 'store'])->name('store');
            Route::get('/{assignment}', [AssignmentController::class, 'show'])
                ->whereNumber('assignment')->name('show');
            Route::get('/{assignment}/ubah', [AssignmentController::class, 'edit'])
                ->whereNumber('assignment')->name('edit');
            Route::put('/{assignment}', [AssignmentController::class, 'update'])
                ->whereNumber('assignment')->name('update');
            Route::delete('/{assignment}', [AssignmentController::class, 'destroy'])
                ->whereNumber('assignment')->name('destroy');
        });

        // PENGINGAT WHATSAPP KE GURU (jadwal otomatis di routes/console.php)
        Route::prefix('pengingat-wa')->name('wa-reminders.')->group(function () {
            Route::get('/', [WaReminderController::class, 'index'])->name('index');
            Route::post('/', [WaReminderController::class, 'store'])->name('store');
            Route::put('/{reminder}', [WaReminderController::class, 'update'])->name('update');
            Route::patch('/{reminder}/toggle', [WaReminderController::class, 'toggle'])->name('toggle');
            Route::post('/{reminder}/send', [WaReminderController::class, 'send'])->name('send');
            Route::delete('/{reminder}', [WaReminderController::class, 'destroy'])->name('destroy');
        });

        // RIWAYAT WHATSAPP
        Route::get('/riwayat-wa', [WaLogController::class, 'index'])->name('wa-logs.index');
        Route::delete('/riwayat-wa/semua', [WaLogController::class, 'destroyAll'])->name('wa-logs.destroy-all');
        Route::delete('/riwayat-wa/{id}', [WaLogController::class, 'destroy'])
            ->whereNumber('id')->name('wa-logs.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | GURU
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:guru')->group(function () {

        Route::get('/siswa-saya', [TeacherStudentController::class, 'index'])
            ->name('teacher.students.index');
        Route::get('/siswa-saya/{student}', [TeacherStudentController::class, 'show'])
            ->name('teacher.students.show');

        Route::resource('developments', DevelopmentController::class);

        // KENAIKAN KELAS (khusus wali kelas, dicek lagi di controller)
        Route::get('/kenaikan-kelas', [KenaikanKelasController::class, 'index'])
            ->name('kenaikan.index');
        Route::post('/kenaikan-kelas', [KenaikanKelasController::class, 'store'])
            ->name('kenaikan.store');
    });

    /*
    |--------------------------------------------------------------------------
    | ORANG TUA
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:orang_tua')->group(function () {
        Route::get('/anak/{student}', [ParentController::class, 'show'])->name('parent.child');
    });
});