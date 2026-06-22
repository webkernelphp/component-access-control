<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('access-control.connection', 'webkernel_primary');
        $tableName = config('access-control.tables.business_modules', 'business_modules');

        Schema::connection($connection)->create($tableName, function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('business_id')->index();
            $table->string('module_slug')->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['business_id', 'module_slug']);
        });
    }

    public function down(): void
    {
        $connection = config('access-control.connection', 'webkernel_primary');
        $tableName = config('access-control.tables.business_modules', 'business_modules');

        Schema::connection($connection)->dropIfExists($tableName);
    }
};
