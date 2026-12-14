<?php

use App\Models\User;
use App\Modules\Academic\Course;
use App\Modules\Knowledge\CourseReference;
use App\Modules\Knowledge\ReferenceStaging;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('courses:assign {course : Course slug} {email : Existing account email} {--role=student : Student or lecturer}', function () {
    $role = $this->option('role');
    if (! in_array($role, [Course::STUDENT, Course::LECTURER], true)) {
        $this->error('Role must be student or lecturer.');

        return 1;
    }

    $course = Course::where('slug', $this->argument('course'))->first();
    $user = User::where('email', strtolower(trim($this->argument('email'))))->first();
    if (! $course || ! $user) {
        $this->error('Course or account was not found.');

        return 1;
    }

    $now = now();
    DB::table('course_memberships')->upsert([[
        'course_id' => $course->id,
        'user_id' => $user->id,
        'role' => $role,
        'created_at' => $now,
        'updated_at' => $now,
    ]], ['course_id', 'user_id'], ['role', 'updated_at']);
    $this->info('Course access saved.');

    return 0;
})->purpose('Assign or update a course membership for an existing account');

Artisan::command('references:stage {course} {file : Path to a local JSON reference record}', function () {
    $course = Course::where('slug', $this->argument('course'))->first();
    $path = $this->argument('file');
    if (! $course || str_contains($path, '://') || ! is_file($path) || ! is_readable($path)) {
        $this->error('Use an existing course and a readable local JSON file.');

        return 1;
    }

    $json = file_get_contents($path, false, null, 0, 32769);
    $payload = $json !== false && strlen($json) <= 32768 ? json_decode($json, true) : null;
    if (! is_array($payload)) {
        $this->error('Expected a JSON record no larger than 32 KiB.');

        return 1;
    }

    $validation = Validator::make($payload, ReferenceStaging::rules());

    if ($validation->fails()) {
        foreach ($validation->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    $reference = ReferenceStaging::create($course->id, $validation->validated());

    if (! $reference->wasRecentlyCreated) {
        $this->error('That version already exists. Use a new version for changes.');

        return 1;
    }

    $this->info('Reference staged, not published.');

    return 0;
})->purpose('Stage one course reference without making it visible');

Artisan::command('references:review {course} {slug} {version} {decision : publish or withdraw} {--reviewer=} {--reason=}', function () {
    $input = [
        'decision' => $this->argument('decision'),
        'reviewer' => trim((string) $this->option('reviewer')),
        'reason' => trim((string) $this->option('reason')),
    ];
    $validation = Validator::make($input, [
        'decision' => [Rule::in(['publish', 'withdraw'])],
        'reviewer' => ['required', 'string', 'max:255', 'not_regex:/^account:/i'],
        'reason' => ['required', 'string', 'max:255'],
    ]);
    if ($validation->fails()) {
        $this->error($validation->errors()->first());

        return 1;
    }

    $course = Course::where('slug', $this->argument('course'))->first();
    if (! $course) {
        $this->error('Course not found.');

        return 1;
    }

    $reference = CourseReference::where('course_id', $course->id)
        ->where('slug', $this->argument('slug'))->where('version', $this->argument('version'))
        ->first();

    if (! $reference?->recordReview($input['decision'], $input['reviewer'], $input['reason'])) {
        $this->error('Reference not found or not eligible for that transition.');

        return 1;
    }

    $this->info('Reference review recorded.');

    return 0;
})->purpose('Publish a staged version or withdraw a published version');
