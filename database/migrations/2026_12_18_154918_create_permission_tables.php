<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * spatie/laravel-permission with teams, where the team is the school (tenant_id) and every id
     * is a ULID. `permissions` is a global catalogue (the same names for every school); roles,
     * and who holds them, belong to one school.
     */
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->string('guard_name');
            // Which built-in template this role was cloned from; null for a role the school made itself.
            $table->string('template_key', 40)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'name', 'guard_name']);
            $table->unique(['tenant_id', 'template_key']);
            // Target of the composite foreign key below: a role assignment must name a role of the same school.
            $table->unique(['tenant_id', 'id']);
        });

        Schema::create('model_has_permissions', function (Blueprint $table): void {
            $table->foreignUlid('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->string('model_type');
            $table->ulid('model_id');
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();

            $table->index(['model_id', 'model_type'], 'model_has_permissions_model_id_model_type_index');
            $table->primary(['tenant_id', 'permission_id', 'model_id', 'model_type'], 'model_has_permissions_primary');
        });

        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->ulid('role_id');
            $table->string('model_type');
            $table->ulid('model_id');
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();

            $table->index(['model_id', 'model_type'], 'model_has_roles_model_id_model_type_index');
            $table->primary(['tenant_id', 'role_id', 'model_id', 'model_type'], 'model_has_roles_primary');
            $table->foreign(['tenant_id', 'role_id'])->references(['tenant_id', 'id'])->on('roles')->cascadeOnDelete();
        });

        Schema::create('role_has_permissions', function (Blueprint $table): void {
            $table->foreignUlid('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->foreignUlid('role_id')->constrained('roles')->cascadeOnDelete();

            $table->primary(['permission_id', 'role_id'], 'role_has_permissions_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');
    }
};
