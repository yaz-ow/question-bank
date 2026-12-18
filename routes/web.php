<?php

use App\Http\Controllers\Admin\AccountDeletionController;
use App\Http\Controllers\Admin\InstructorController;
use App\Http\Controllers\Admin\Questions\QuestionController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudentResultController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Instructor\CourseController;
use App\Http\Controllers\Student\AcademicController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\QuizController;
use App\Http\Controllers\Student\ResultController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

// Student registration
Route::get('/register', function () {
    return Inertia::render('RegisterPage');
})->name('register');
Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:registration');

// Student login
Route::get('/login/student', function () {
    return Inertia::render('LoginStudentPage', [
        'universityId' => session()->getOldInput('university_id', ''),
    ]);
})->name('login-student.show');
Route::post('/login/student', [LoginController::class, 'studentStore'])->name('login-student.store')->middleware('throttle:authentication');

// Shared administration and instructor login card
Route::get('/login/admin', function () {
    return Inertia::render('LoginAdminPage', [
        'email' => session()->getOldInput('email', ''),
        'portal' => old('portal') === 'instructor' ? 'instructor' : 'admin',
    ]);
})->name('login-admin.show');
Route::post('/login/admin', [LoginController::class, 'adminStore'])->name('login-admin.store')->middleware('throttle:authentication');

// Logout
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

// Password reset request forms
Route::get('/password/request/student', function () {
    return Inertia::render('ForgotPasswordStudentPage');
})->name('password-request-student.show');
Route::get('/password/request/admin', function () {
    return Inertia::render('ForgotPasswordAdminPage');
})->name('password-request-admin.show');

// Password reset request handling
Route::post('/password/request/student', [ForgotPasswordController::class, 'studentStore'])->name('password-request-store')->middleware('throttle:authentication');
Route::post('/password/request/admin', [ForgotPasswordController::class, 'adminStore'])->name('password-request-admin')->middleware('throttle:authentication');

// Password reset forms
Route::get('/password/reset/student/{token}', function ($token) {
    return Inertia::render('ResetPasswordStudentPage', ['token' => $token, 'email' => request()->query('email', '')]);
})->name('password-reset.student');
Route::get('/password/reset/admin/{token}', function ($token) {
    return Inertia::render('ResetPasswordAdminPage', ['token' => $token, 'email' => request()->query('email', '')]);
})->name('password-reset.admin');

// Password reset handling
Route::post('/password/reset/student', [ResetPasswordController::class, 'studentStore'])->name('password-reset.student.store')->middleware('throttle:authentication');
Route::post('/password/reset/admin', [ResetPasswordController::class, 'adminStore'])->name('password-reset.admin.store')->middleware('throttle:authentication');

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return Inertia::render('WelcomePage');
});

// Student and admin dashboards
Route::middleware(['auth', 'active', 'auth.session'])->group(function () {
    Route::get('/student/dashboard', [DashboardController::class, 'index'])
        ->name('student.dashboard')->middleware('role:student');

    // Student academic browsing
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('results', [ResultController::class, 'index'])->name('results.index');
        Route::get('results/{attempt}', [ResultController::class, 'show'])->name('results.show');
        Route::post('courses/{subject}/quizzes', [QuizController::class, 'store'])
            ->name('quizzes.store')->middleware('throttle:quiz-starts');
        Route::get('quizzes/{attempt}', [QuizController::class, 'show'])->name('quizzes.show');
        Route::post('quizzes/{attempt}/answer', [QuizController::class, 'answer'])
            ->name('quizzes.answer')->middleware('throttle:quiz-actions');
        Route::post('quizzes/{attempt}/next', [QuizController::class, 'next'])
            ->name('quizzes.next')->middleware('throttle:quiz-actions');
        Route::post('quizzes/{attempt}/abandon', [QuizController::class, 'abandon'])
            ->name('quizzes.abandon')->middleware('throttle:quiz-actions');
        Route::post('quizzes/{attempt}/retry', [QuizController::class, 'retry'])
            ->name('quizzes.retry')->middleware('throttle:quiz-starts');
    });

    Route::get('/student/levels', [AcademicController::class, 'levels'])
        ->name('student.levels')->middleware('role:student');
    Route::get('/student/level/{level}/courses', [AcademicController::class, 'levelCourses'])
        ->name('student.level.courses')->middleware('role:student');
    Route::get('/student/level/{level}/course/{id}', [AcademicController::class, 'courseDetails'])
        ->name('student.course.details')->middleware('role:student');

    Route::middleware('role:instructor')->prefix('instructor')->name('instructor.')->group(function () {
        Route::get('courses', [CourseController::class, 'index'])->name('courses.index');
    });

    foreach (['admin', 'instructor'] as $portal) {
        Route::middleware('role:'.$portal)->prefix($portal)->name($portal.'.')->group(function () {
            Route::get('student-results', [StudentResultController::class, 'index'])->name('student-results.index');
            Route::get('student-results/{subject}/students/{user}/attempts/{attempt}/answers.xlsx', [StudentResultController::class, 'export'])
                ->name('student-results.export')->middleware('throttle:admin-actions');

            Route::prefix('subjects/{subject}')->group(function () {
                Route::get('questions/download-template', [QuestionController::class, 'downloadTemplate'])->name('questions.download.template');
                Route::post('questions/upload-preview', [QuestionController::class, 'uploadPreview'])->block(10, 10)->name('questions.upload.preview');
                Route::post('questions/import-confirm', [QuestionController::class, 'importConfirm'])->block(10, 10)->name('questions.import.confirm');
                Route::delete('questions/import-preview', [QuestionController::class, 'cancelImport'])->block(10, 10)->name('questions.import.cancel');
                Route::resource('questions', QuestionController::class)
                    ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->names('questions');
            });
        });
    }

    Route::middleware(['auth', 'active', 'auth.session', 'role:admin'])->group(function () {
        Route::get('/admin/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])
            ->name('admin.dashboard');

        Route::resource('admin/subjects', SubjectController::class)->names('admin.subjects');

        Route::middleware(['role:admin'])->group(function () {
            // Admin student management
            Route::get('/admin/students', [StudentController::class, 'index'])->name('admin.students.index');
            Route::post('/admin/students/{user}/toggle', [StudentController::class, 'toggle'])->name('admin.students.toggle')->middleware('throttle:admin-actions');

            // Founder-only instructor management
            Route::get('/admin/instructors', [InstructorController::class, 'index'])->name('admin.instructors.index');
            Route::get('/admin/instructors/create', [InstructorController::class, 'create'])->name('admin.instructors.create');
            Route::post('/admin/instructors', [InstructorController::class, 'store'])->name('admin.instructors.store')->middleware('throttle:admin-actions');
            Route::put('/admin/instructors/{user}/subjects', [InstructorController::class, 'subjects'])->name('admin.instructors.subjects')->middleware('throttle:admin-actions');
            Route::put('/admin/instructors/{user}', [InstructorController::class, 'update'])->name('admin.instructors.update')->middleware('throttle:admin-actions');
            Route::post('/admin/instructors/{user}/toggle', [InstructorController::class, 'toggle'])->name('admin.instructors.toggle')->middleware('throttle:admin-actions');

            Route::middleware('throttle:account-deletions')->group(function () {
                Route::delete('/admin/students/{user}', [AccountDeletionController::class, 'destroyStudent'])
                    ->name('admin.students.destroy');
                Route::delete('/admin/instructors/{user}', [AccountDeletionController::class, 'destroyInstructor'])
                    ->name('admin.instructors.destroy');
            });
        });
    });
});
