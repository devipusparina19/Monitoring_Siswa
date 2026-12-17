<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevelopmentController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\OrangTuaController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherStudentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\WaLogController;
use App\Http\Controllers\WaReminderController;
// use App\Http\Controllers\WaWebhookController;

Route::get('/', function () {
    return redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| LOGIN
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');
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

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    /*
    |--------------------------------------------------------------------------
    | PROFIL SAYA
    |--------------------------------------------------------------------------
    */

    Route::get('/profil', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::put('/profil', [ProfileController::class, 'updateIdentity'])
        ->name('profile.update');

    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password');

    /*
    |--------------------------------------------------------------------------
    | ADMIN
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin')->group(function () {

        // AKUN LOGIN
        Route::resource('users', UserController::class)
            ->except(['show']);

        // DATA GURU (termasuk halaman detail: gurus.show)
        Route::resource('gurus', GuruController::class);

        // DATA ORANG TUA
        Route::resource('orang-tua', OrangTuaController::class)
            ->except(['show'])
            ->parameters([
                'orang-tua' => 'orangTua',
            ]);

        // DATA SISWA
        Route::resource('students', StudentController::class)
            ->except(['show']);

        // DATA KELAS
        Route::resource('classrooms', ClassroomController::class)
            ->except(['show']);

        // DATA MATA PELAJARAN
        Route::resource('subjects', SubjectController::class)
            ->except(['show']);

        /*
        |--------------------------------------------------------------------------
        | PENUGASAN GURU
        |--------------------------------------------------------------------------
        */

        Route::get('/penugasan', [AssignmentController::class, 'index'])
            ->name('assignments.index');

        Route::post('/penugasan', [AssignmentController::class, 'store'])
            ->name('assignments.store');

        Route::delete('/penugasan/{assignment}', [AssignmentController::class, 'destroy'])
            ->name('assignments.destroy');

        /*
        |--------------------------------------------------------------------------
        | PENGINGAT WHATSAPP
        |--------------------------------------------------------------------------
        */

        Route::get('/pengingat-wa', [WaReminderController::class, 'index'])
            ->name('wa-reminders.index');

        Route::post('/pengingat-wa', [WaReminderController::class, 'store'])
            ->name('wa-reminders.store');

        Route::put('/pengingat-wa/{reminder}', [WaReminderController::class, 'update'])
            ->name('wa-reminders.update');

        Route::delete('/pengingat-wa/{reminder}', [WaReminderController::class, 'destroy'])
            ->name('wa-reminders.destroy');

        /*
        |--------------------------------------------------------------------------
        | RIWAYAT WHATSAPP
        |--------------------------------------------------------------------------
        */

        Route::get('/riwayat-wa', [WaLogController::class, 'index'])
            ->name('wa-logs.index');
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

        Route::resource('developments', DevelopmentController::class)
            ->except(['show']);

        Route::resource('videos', VideoController::class)
            ->only(['index', 'create', 'store', 'destroy']);
    });

    /*
    |--------------------------------------------------------------------------
    | ORANG TUA
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:orang_tua')->group(function () {

        Route::get('/anak/{student}', [ParentController::class, 'show'])
            ->name('parent.child');
    });
});