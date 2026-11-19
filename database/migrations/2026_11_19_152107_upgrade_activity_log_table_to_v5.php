<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Приведение таблицы activity_log к схеме spatie/laravel-activitylog v5:
 * изменения атрибутов модели (attributes/old) переезжают из properties
 * в отдельную колонку attribute_changes, колонка batch_uuid удаляется.
 */
return new class () extends Migration {
    /** @var list<string> */
    private const array CHANGE_KEYS = ['attributes', 'old'];

    public function up(): void
    {
        Schema::table('activity_log', function (Blueprint $table): void {
            $table->json('attribute_changes')->nullable()->after('causer_id');
        });

        DB::table('activity_log')
            ->whereNotNull('properties')
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $properties = $this->decode($row->properties);
                    $changes = array_intersect_key($properties, array_flip(self::CHANGE_KEYS));

                    if ($changes === []) {
                        continue;
                    }

                    $remaining = array_diff_key($properties, array_flip(self::CHANGE_KEYS));

                    DB::table('activity_log')->where('id', $row->id)->update([
                        'attribute_changes' => json_encode($changes, JSON_THROW_ON_ERROR),
                        'properties' => $remaining === [] ? null : json_encode($remaining, JSON_THROW_ON_ERROR),
                    ]);
                }
            });

        Schema::table('activity_log', function (Blueprint $table): void {
            $table->dropColumn('batch_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table): void {
            $table->uuid('batch_uuid')->nullable()->after('properties');
        });

        DB::table('activity_log')
            ->whereNotNull('attribute_changes')
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $properties = array_merge(
                        $this->decode($row->properties),
                        $this->decode($row->attribute_changes),
                    );

                    DB::table('activity_log')->where('id', $row->id)->update([
                        'properties' => json_encode($properties, JSON_THROW_ON_ERROR),
                    ]);
                }
            });

        Schema::table('activity_log', function (Blueprint $table): void {
            $table->dropColumn('attribute_changes');
        });
    }

    /**
     * Декодирует JSON-колонку в ассоциативный массив (null и мусор → пустой массив).
     *
     * @return array<string, mixed>
     */
    private function decode(?string $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }
};
