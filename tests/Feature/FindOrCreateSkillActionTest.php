<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Skill\FindOrCreateSkillAction;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class FindOrCreateSkillActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_existing_skill_regardless_of_case_and_whitespace(): void
    {
        $user = User::factory()->create();
        $existing = Skill::factory()->for($user)->create(['title' => 'Английский']);

        $skill = new FindOrCreateSkillAction()->execute($user, '  англИЙСКИЙ ');

        $this->assertTrue($skill->is($existing));
        $this->assertFalse($skill->wasRecentlyCreated);
        $this->assertDatabaseCount('skills', 1);
    }

    public function test_creates_trimmed_skill_with_normalized_title(): void
    {
        $user = User::factory()->create();

        $skill = new FindOrCreateSkillAction()->execute($user, ' PostgreSQL ');

        $this->assertTrue($skill->wasRecentlyCreated);
        $this->assertDatabaseHas('skills', [
            'id' => $skill->id,
            'user_id' => $user->id,
            'title' => 'PostgreSQL',
            'title_normalized' => 'postgresql',
        ]);
    }

    public function test_returns_skill_created_by_concurrent_request(): void
    {
        $user = User::factory()->create();
        $concurrentInsertDone = false;

        // Параллельный запрос создаёт навык сразу после того, как этот запрос не нашёл его.
        DB::listen(function (QueryExecuted $query) use ($user, &$concurrentInsertDone): void {
            if ($concurrentInsertDone || ! str_starts_with($query->sql, 'select') || ! str_contains($query->sql, '"skills"')) {
                return;
            }

            $concurrentInsertDone = true;
            DB::table('skills')->insert([
                'user_id' => $user->id,
                'title' => 'Redis',
                'title_normalized' => 'redis',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $skill = new FindOrCreateSkillAction()->execute($user, 'redis');

        $this->assertTrue($concurrentInsertDone);
        $this->assertFalse($skill->wasRecentlyCreated);
        $this->assertSame('Redis', $skill->title);
        $this->assertDatabaseCount('skills', 1);
    }

    public function test_rejects_blank_title(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FindOrCreateSkillAction()->execute(User::factory()->create(), '   ');
    }
}
