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
        $tables = config('access-control.tables');

        Schema::connection($connection)->create($tables['permissions'], function (Blueprint $table): void {
            $table->id();
            $table->string('name', 512);
            $table->string('guard_name');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::connection($connection)->create($tables['roles'], function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::connection($connection)->create($tables['model_has_permissions'], function (Blueprint $table) use ($tables): void {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type'], 'model_has_permissions_model_id_model_type_index');

            $table->foreign('permission_id')
                ->references('id')
                ->on($tables['permissions'])
                ->cascadeOnDelete();

            $table->primary(
                ['permission_id', 'model_id', 'model_type'],
                'model_has_permissions_permission_model_type_primary',
            );
        });

        Schema::connection($connection)->create($tables['model_has_roles'], function (Blueprint $table) use ($tables): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type'], 'model_has_roles_model_id_model_type_index');

            $table->foreign('role_id')
                ->references('id')
                ->on($tables['roles'])
                ->cascadeOnDelete();

            $table->primary(
                ['role_id', 'model_id', 'model_type'],
                'model_has_roles_role_model_type_primary',
            );
        });

        Schema::connection($connection)->create($tables['role_has_permissions'], function (Blueprint $table) use ($tables): void {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');

            $table->foreign('permission_id')
                ->references('id')
                ->on($tables['permissions'])
                ->cascadeOnDelete();

            $table->foreign('role_id')
                ->references('id')
                ->on($tables['roles'])
                ->cascadeOnDelete();

            $table->primary(['permission_id', 'role_id'], 'role_has_permissions_permission_id_role_id_primary');
        });
    }

    public function down(): void
    {
        $connection = config('access-control.connection', 'webkernel_primary');
        $tables = config('access-control.tables');

        Schema::connection($connection)->dropIfExists($tables['role_has_permissions']);
        Schema::connection($connection)->dropIfExists($tables['model_has_roles']);
        Schema::connection($connection)->dropIfExists($tables['model_has_permissions']);
        Schema::connection($connection)->dropIfExists($tables['roles']);
        Schema::connection($connection)->dropIfExists($tables['permissions']);
    }
};
