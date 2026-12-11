<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `actions` es la tabla pivote usuario↔rol (User::roles()). No tenía índices: cada consulta de
 * permisos por rol (whereHas('roles'), User::permission(), $user->can() vía rol) la recorría
 * completa, una vez por usuario en los listados (~1-2 s por consulta). Solo agrega índices.
 */
return new class extends Migration
{
    public function up(): void
    {
        $existentes = collect(Schema::getIndexes('actions'))->pluck('name')->all();
        Schema::table('actions', function (Blueprint $table) use ($existentes) {
            if (!in_array('actions_user_id_role_id_index', $existentes, true)) {
                $table->index(['user_id', 'role_id'], 'actions_user_id_role_id_index');
            }
            if (!in_array('actions_role_id_index', $existentes, true)) {
                $table->index('role_id', 'actions_role_id_index');
            }
        });
    }

    public function down(): void
    {
        $existentes = collect(Schema::getIndexes('actions'))->pluck('name')->all();
        Schema::table('actions', function (Blueprint $table) use ($existentes) {
            if (in_array('actions_user_id_role_id_index', $existentes, true)) {
                $table->dropIndex('actions_user_id_role_id_index');
            }
            if (in_array('actions_role_id_index', $existentes, true)) {
                $table->dropIndex('actions_role_id_index');
            }
        });
    }
};
