<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ActivityLogV5MigrationTest extends TestCase
{
    use RefreshDatabase;

    private const string MIGRATION_PATH = 'database/migrations/2026_11_19_152107_upgrade_activity_log_table_to_v5.php';

    public function test_up_moves_model_changes_to_attribute_changes_and_drops_batch_uuid(): void
    {
        $this->rollbackMigration();

        $this->assertTrue(Schema::hasColumn('activity_log', 'batch_uuid'));
        $this->assertFalse(Schema::hasColumn('activity_log', 'attribute_changes'));

        $updatedId = $this->insertActivity([
            'attributes' => ['title' => 'Новое'],
            'old' => ['title' => 'Старое'],
        ]);
        $mixedId = $this->insertActivity([
            'attributes' => ['job_status_id' => 2],
            'old_status' => 'Новая',
            'new_status' => 'Собеседование',
        ]);
        $customId = $this->insertActivity(['comment_body' => 'Комментарий']);
        $emptyId = $this->insertActivity(null);

        $this->runMigration();

        $this->assertFalse(Schema::hasColumn('activity_log', 'batch_uuid'));
        $this->assertTrue(Schema::hasColumn('activity_log', 'attribute_changes'));

        $this->assertSame(
            ['attributes' => ['title' => 'Новое'], 'old' => ['title' => 'Старое']],
            $this->decodedColumn($updatedId, 'attribute_changes'),
        );
        $this->assertNull($this->decodedColumn($updatedId, 'properties'));

        $this->assertSame(
            ['attributes' => ['job_status_id' => 2]],
            $this->decodedColumn($mixedId, 'attribute_changes'),
        );
        $this->assertSame(
            ['old_status' => 'Новая', 'new_status' => 'Собеседование'],
            $this->decodedColumn($mixedId, 'properties'),
        );

        $this->assertNull($this->decodedColumn($customId, 'attribute_changes'));
        $this->assertSame(['comment_body' => 'Комментарий'], $this->decodedColumn($customId, 'properties'));

        $this->assertNull($this->decodedColumn($emptyId, 'attribute_changes'));
        $this->assertNull($this->decodedColumn($emptyId, 'properties'));
    }

    public function test_down_merges_attribute_changes_back_into_properties(): void
    {
        $id = DB::table('activity_log')->insertGetId([
            'log_name' => 'job',
            'description' => 'Вакансия обновлена',
            'event' => 'updated',
            'attribute_changes' => json_encode(['attributes' => ['title' => 'Новое']], JSON_THROW_ON_ERROR),
            'properties' => json_encode(['old_status' => 'Новая'], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->rollbackMigration();

        $this->assertFalse(Schema::hasColumn('activity_log', 'attribute_changes'));
        $this->assertTrue(Schema::hasColumn('activity_log', 'batch_uuid'));
        $this->assertSame(
            ['old_status' => 'Новая', 'attributes' => ['title' => 'Новое']],
            $this->decodedColumn($id, 'properties'),
        );
    }

    private function rollbackMigration(): void
    {
        $this->assertSame(0, Artisan::call('migrate:rollback', ['--path' => self::MIGRATION_PATH]));
    }

    private function runMigration(): void
    {
        $this->assertSame(0, Artisan::call('migrate', ['--path' => self::MIGRATION_PATH]));
    }

    /**
     * @param  array<string, mixed>|null  $properties
     */
    private function insertActivity(?array $properties): int
    {
        return DB::table('activity_log')->insertGetId([
            'log_name' => 'job',
            'description' => 'Вакансия обновлена',
            'event' => 'updated',
            'properties' => $properties === null ? null : json_encode($properties, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodedColumn(int $id, string $column): ?array
    {
        $value = DB::table('activity_log')->where('id', $id)->value($column);

        if (! is_string($value)) {
            return null;
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
