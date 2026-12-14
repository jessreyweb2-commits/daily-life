<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Legacy tables (created before the `dp_` prefix was introduced) mapped to
     * their prefixed names. On a fresh database these migrations create the
     * prefixed tables directly and this migration is a no-op.
     *
     * @var array<string, string>
     */
    private array $tables = [
        'users' => 'dp_users',
        'daily_plans' => 'dp_daily_plans',
        'daily_plan_items' => 'dp_daily_plan_items',
        'tasks' => 'dp_tasks',
        'time_entries' => 'dp_time_entries',
        'alarms' => 'dp_alarms',
        'pomodoro_sessions' => 'dp_pomodoro_sessions',
        'scheduled_events' => 'dp_scheduled_events',
        'daily_affirmations' => 'dp_daily_affirmations',
        'dynamic_affirmations' => 'dp_dynamic_affirmations',
        'daily_quotes' => 'dp_daily_quotes',
    ];

    /**
     * Foreign keys to migrate, keyed by legacy table name.
     *
     * @var array<string, array<int, array{column: string, references: string}>>
     */
    private array $foreignKeys = [
        'daily_plans' => [
            ['column' => 'user_id', 'references' => 'users'],
        ],
        'daily_plan_items' => [
            ['column' => 'daily_plan_id', 'references' => 'daily_plans'],
        ],
        'tasks' => [
            ['column' => 'user_id', 'references' => 'users'],
        ],
        'time_entries' => [
            ['column' => 'user_id', 'references' => 'users'],
        ],
        'alarms' => [
            ['column' => 'user_id', 'references' => 'users'],
        ],
        'pomodoro_sessions' => [
            ['column' => 'user_id', 'references' => 'users'],
        ],
        'scheduled_events' => [
            ['column' => 'user_id', 'references' => 'users'],
        ],
        'daily_affirmations' => [
            ['column' => 'user_id', 'references' => 'users'],
        ],
        'dynamic_affirmations' => [
            ['column' => 'user_id', 'references' => 'users'],
        ],
        'daily_quotes' => [
            ['column' => 'user_id', 'references' => 'users'],
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('users') || Schema::hasTable('dp_users')) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        foreach ($this->foreignKeys as $table => $constraints) {
            foreach ($constraints as $constraint) {
                Schema::table($table, function (Blueprint $blueprint) use ($table, $constraint) {
                    $blueprint->dropForeign("{$table}_{$constraint['column']}_foreign");
                });
            }
        }

        foreach ($this->tables as $from => $to) {
            Schema::rename($from, $to);
        }

        foreach ($this->foreignKeys as $table => $constraints) {
            foreach ($constraints as $constraint) {
                $newTable = $this->tables[$table];
                $newReferences = $this->tables[$constraint['references']];

                Schema::table($newTable, function (Blueprint $blueprint) use ($constraint, $newReferences) {
                    $blueprint->foreign($constraint['column'], "{$blueprint->getTable()}_{$constraint['column']}_foreign")
                        ->references('id')
                        ->on($newReferences)
                        ->cascadeOnDelete();
                });
            }
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        if (! Schema::hasTable('dp_users') || Schema::hasTable('users')) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        foreach ($this->foreignKeys as $table => $constraints) {
            $newTable = $this->tables[$table];

            foreach ($constraints as $constraint) {
                Schema::table($newTable, function (Blueprint $blueprint) use ($newTable, $constraint) {
                    $blueprint->dropForeign("{$newTable}_{$constraint['column']}_foreign");
                });
            }
        }

        foreach ($this->tables as $from => $to) {
            Schema::rename($to, $from);
        }

        foreach ($this->foreignKeys as $table => $constraints) {
            foreach ($constraints as $constraint) {
                $newReferences = $this->tables[$constraint['references']];

                Schema::table($table, function (Blueprint $blueprint) use ($constraint, $newReferences) {
                    $blueprint->foreign($constraint['column'], "{$blueprint->getTable()}_{$constraint['column']}_foreign")
                        ->references('id')
                        ->on($newReferences)
                        ->cascadeOnDelete();
                });
            }
        }

        Schema::enableForeignKeyConstraints();
    }
};
