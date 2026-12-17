<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Job;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SkillTitleNormalizedMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const string MIGRATION_PATH = 'database/migrations/2026_12_17_213955_add_title_normalized_to_skills_table.php';

    public function test_up_merges_case_duplicates_and_keeps_job_links(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $firstJob = Job::factory()->for($user)->create();
        $secondJob = Job::factory()->for($user)->create();

        $this->rollbackMigration();
        $this->assertFalse(Schema::hasColumn('skills', 'title_normalized'));

        $keeperId = $this->insertSkill($user, 'Laravel');
        $trailingSpaceId = $this->insertSkill($user, 'laravel ');
        $upperCaseId = $this->insertSkill($user, 'LARAVEL');
        $cyrillicId = $this->insertSkill($user, 'Английский');
        $otherUserSkillId = $this->insertSkill($otherUser, 'laravel');

        $this->attach($firstJob, $keeperId);
        $this->attach($firstJob, $trailingSpaceId);
        $this->attach($secondJob, $upperCaseId);
        $this->attach($secondJob, $cyrillicId);

        $this->runMigration();

        $this->assertEquals(
            [$keeperId, $cyrillicId, $otherUserSkillId],
            DB::table('skills')->orderBy('id')->pluck('id')->all(),
        );
        $this->assertDatabaseHas('skills', ['id' => $keeperId, 'title' => 'Laravel', 'title_normalized' => 'laravel']);
        $this->assertDatabaseHas('skills', ['id' => $cyrillicId, 'title_normalized' => 'английский']);
        $this->assertDatabaseHas('skills', ['id' => $otherUserSkillId, 'title_normalized' => 'laravel']);

        $this->assertEquals([$keeperId], $this->linkedSkillIds($firstJob));
        $this->assertEquals([$keeperId, $cyrillicId], $this->linkedSkillIds($secondJob));
    }

    public function test_up_enforces_unique_normalized_title_per_user(): void
    {
        $user = User::factory()->create();
        $this->insertSkill($user, 'Docker', 'docker');

        $this->expectException(UniqueConstraintViolationException::class);

        $this->insertSkill($user, 'DOCKER', 'docker');
    }

    public function test_down_drops_normalized_title(): void
    {
        $this->rollbackMigration();

        $this->assertFalse(Schema::hasColumn('skills', 'title_normalized'));
        $this->assertTrue(Schema::hasColumn('skills', 'title'));
    }

    private function rollbackMigration(): void
    {
        $this->assertSame(0, Artisan::call('migrate:rollback', ['--path' => self::MIGRATION_PATH]));
    }

    private function runMigration(): void
    {
        $this->assertSame(0, Artisan::call('migrate', ['--path' => self::MIGRATION_PATH]));
    }

    private function insertSkill(User $user, string $title, ?string $normalized = null): int
    {
        $row = [
            'user_id' => $user->id,
            'title' => $title,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if ($normalized !== null) {
            $row['title_normalized'] = $normalized;
        }

        return DB::table('skills')->insertGetId($row);
    }

    private function attach(Job $job, int $skillId): void
    {
        DB::table('job_skill')->insert(['job_id' => $job->id, 'skill_id' => $skillId]);
    }

    /**
     * @return array<mixed>
     */
    private function linkedSkillIds(Job $job): array
    {
        return DB::table('job_skill')
            ->where('job_id', $job->id)
            ->orderBy('skill_id')
            ->pluck('skill_id')
            ->all();
    }
}
