<?php

use App\Modules\Academic\CourseController;
use App\Modules\Academic\CourseCurriculumController;
use App\Modules\Academic\CourseLessonController;
use App\Modules\Adaptive\CoursePathController;
use App\Modules\Assessment\CourseQuizController;
use App\Modules\Assessment\StarterDiagnosticController;
use App\Modules\Identity\SessionController;
use App\Modules\Intelligence\CourseTutorController;
use App\Modules\Knowledge\CourseReferenceController;
use App\Modules\Knowledge\CourseReferenceReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['data' => ['name' => 'Muamalah AI']]));

Route::prefix('api/v1')->group(function (): void {
    Route::post('/register', [SessionController::class, 'register'])->middleware('throttle:5,1,register:');
    Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:10,1,login:');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/learning/starter-diagnostic', [StarterDiagnosticController::class, 'show']);
        Route::post('/learning/starter-diagnostic', [StarterDiagnosticController::class, 'store'])->middleware('throttle:20,1,starter-diagnostic:');
        Route::get('/courses', [CourseController::class, 'index']);
        Route::get('/courses/{course}', [CourseController::class, 'show']);
        Route::get('/courses/{course}/path', CoursePathController::class);
        Route::get('/courses/{course}/curriculum', CourseCurriculumController::class);
        Route::get('/courses/{course}/roster', [CourseController::class, 'roster']);
        Route::get('/courses/{course}/lessons', [CourseLessonController::class, 'index']);
        Route::get('/courses/{course}/lessons/{lesson}', [CourseLessonController::class, 'show']);
        Route::put('/courses/{course}/lessons/{lesson}/completion', [CourseLessonController::class, 'complete']);
        Route::get('/courses/{course}/lessons/{lesson}/quiz', [CourseQuizController::class, 'show']);
        Route::post('/courses/{course}/lessons/{lesson}/quiz', [CourseQuizController::class, 'store'])
            ->middleware('throttle:20,1,course-quiz:');
        Route::get('/courses/{course}/lessons/{lesson}/competency-check', [CourseQuizController::class, 'show'])
            ->name('course-competency.show');
        Route::post('/courses/{course}/lessons/{lesson}/competency-check', [CourseQuizController::class, 'store'])
            ->middleware('throttle:20,1,course-competency:')->name('course-competency.store');
        Route::get('/courses/{course}/references', [CourseReferenceController::class, 'index']);
        Route::get('/courses/{course}/reference-review', [CourseReferenceReviewController::class, 'index']);
        Route::post('/courses/{course}/reference-review', [CourseReferenceReviewController::class, 'stage'])
            ->middleware('throttle:20,1,reference-stage:');
        Route::get('/courses/{course}/reference-review/{reference}/{version}', [CourseReferenceReviewController::class, 'show']);
        Route::post('/courses/{course}/references/{reference}/{version}/review', CourseReferenceReviewController::class)
            ->middleware('throttle:20,1,reference-review:');
        Route::get('/courses/{course}/reference-history/{reference}/{version}', [CourseReferenceController::class, 'withdrawn']);
        Route::get('/courses/{course}/references/{reference}/{version}', [CourseReferenceController::class, 'show'])
            ->name('courses.references.show');
        Route::post('/courses/{course}/tutor/answers', CourseTutorController::class)
            ->middleware('throttle:20,1,course-tutor:');
        Route::get('/me', [SessionController::class, 'me']);
        Route::post('/logout', [SessionController::class, 'logout']);
    });
});
