<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** @var list<string> */
    private array $tables = [
        'users',
        'vehicles',
        'vehicle_photos',
        'leads',
        'lead_documents',
        'guarantors',
        'guarantor_documents',
        'bug_reports',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasColumn($table, 'ulid')) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) {
                $t->char('ulid', 26)->nullable()->after('id');
            });

            DB::table($table)
                ->whereNull('ulid')
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($table) {
                    foreach ($rows as $row) {
                        DB::table($table)
                            ->where('id', $row->id)
                            ->update(['ulid' => (string) Str::ulid()]);
                    }
                });

            Schema::table($table, function (Blueprint $t) {
                $t->char('ulid', 26)->nullable(false)->change();
                $t->unique('ulid');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasColumn($table, 'ulid')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropUnique($table.'_ulid_unique');
                $t->dropColumn('ulid');
            });
        }
    }
};
