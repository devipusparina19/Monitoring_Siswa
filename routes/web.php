<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevelopmentController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherStudentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\WaLogController;
use App\Http\Controllers\WaReminderController;
// use App\Http\Controllers\WaWebhookController; // aktifkan hanya jika mengerjakan fitur C

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');
});

/*
|--------------------------------------------------------------------------
| WEBHOOK WHATSAPP (opsional, fitur C)
| Tidak boleh di dalam middleware auth, karena dipanggil oleh server Fonnte.
| Jika diaktifkan, kecualikan CSRF di bootstrap/app.php (lihat bagian 6).
|--------------------------------------------------------------------------
*/
// Route::post('/wa/webhook', [WaWebhookController::class, 'handle'])
//     ->name('wa.webhook');

Route::middleware('auth')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    /*
    |--------------------------------------------------------------------------
    | PROFIL SAYA (semua peran yang sudah masuk)
    | Dibuka dari avatar di sidebar / topbar: edit identitas & ganti kata sandi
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

        Route::resource('users', UserController::class)->except(['show']);

        Route::resource('students', StudentController::class)->except(['show']);

        Route::resource('classrooms', ClassroomController::class)->except(['show']);

        Route::resource('subjects', SubjectController::class)->except(['show']);

        Route::get('/penugasan', [AssignmentController::class, 'index'])
            ->name('assignments.index');

        Route::post('/penugasan', [AssignmentController::class, 'store'])
            ->name('assignments.store');

        Route::delete('/penugasan/{assignment}', [AssignmentController::class, 'destroy'])
            ->name('assignments.destroy');

        /* Pengingat WhatsApp untuk guru (diatur admin) */
        Route::get('/pengingat-wa', [WaReminderController::class, 'index'])
            ->name('wa-reminders.index');

        Route::post('/pengingat-wa', [WaReminderController::class, 'store'])
            ->name('wa-reminders.store');

        Route::put('/pengingat-wa/{reminder}', [WaReminderController::class, 'update'])
            ->name('wa-reminders.update');

        Route::delete('/pengingat-wa/{reminder}', [WaReminderController::class, 'destroy'])
            ->name('wa-reminders.destroy');

        /* Riwayat pengiriman WhatsApp */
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

        // Nama route disamakan dengan yang sudah dipakai layout & dashboard orang tua
        Route::get('/anak/{student}', [ParentController::class, 'show'])
            ->name('parent.child');
    });
});