<?php

namespace App\Modules\Adaptive;

use App\Modules\Academic\Course;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use stdClass;

final class MasteryEvidenceLedger
{
    /**
     * Internal only. The assessment caller must supply a stable ID for an accepted,
     * server-scored answer and a competency from the item's approved mapping.
     */
    public function record(
        int $courseId,
        int $userId,
        string $competency,
        string $answerId,
        string $revision,
        string $itemKey,
        bool $correct,
    ): stdClass {
        if (! Str::isUuid($answerId) || collect([$competency, $revision, $itemKey])
            ->contains(fn (string $value) => blank($value) || mb_strlen($value) > 80)) {
            throw new InvalidArgumentException('A stable answer ID, competency, revision and item key are required.');
        }

        return DB::transaction(function () use ($courseId, $userId, $competency, $answerId, $revision, $itemKey, $correct): stdClass {
            $membership = DB::table('course_memberships')->where([
                'course_id' => $courseId, 'user_id' => $userId, 'role' => Course::STUDENT,
            ])->lockForUpdate()->first();
            if (! $membership) {
                throw new LogicException('Mastery evidence requires a student enrollment.');
            }

            $events = DB::table('mastery_events')->where([
                'course_id' => $courseId, 'user_id' => $userId, 'competency' => $competency,
            ]);
            $answerKey = strtolower($answerId);
            $existing = (clone $events)->where('answer_id', $answerKey)->lockForUpdate()->first();
            if ($existing) {
                if ($existing->assessment_revision !== $revision || $existing->item_key !== $itemKey
                    || (bool) $existing->correct !== $correct) {
                    throw new LogicException('Conflicting evidence for the same answer.');
                }

                return $existing;
            }

            $previous = (clone $events)->orderByDesc('id')->lockForUpdate()->value('next_prior');
            $estimate = (new BayesianKnowledgeTracing)->observe($previous === null ? null : (float) $previous, $correct);
            $id = DB::table('mastery_events')->insertGetId([
                'course_id' => $courseId,
                'user_id' => $userId,
                'competency' => $competency,
                'answer_id' => $answerKey,
                'assessment_revision' => $revision,
                'item_key' => $itemKey,
                'correct' => $correct,
                'parameter_version' => BayesianKnowledgeTracing::STARTER_VERSION,
                'prior' => $estimate['prior'],
                'posterior' => $estimate['posterior'],
                'next_prior' => $estimate['nextPrior'],
                'observed_at' => now(),
            ]);

            return $events->where('id', $id)->first();
        }, attempts: 3);
    }
}
