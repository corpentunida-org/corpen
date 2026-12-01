<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo Calidad · Gestión documental.
 *
 * Áreas: se reutiliza sgrh_areas (área propietaria del documento). La pertenencia del usuario a
 * un área, con su rol dentro de ella, vive en cal_area_usuario (SGRH no relaciona a casi ningún
 * usuario con su área).
 *
 * Permisos (modelo de herencia, como SharePoint): cal_permisos asigna a una carpeta o documento un
 * nivel (1 ver · 2 descargar · 3 editar · 4 eliminar · 5 administrar) para un área, un usuario o
 * «todos». Carpetas y documentos heredan de su carpeta padre mientras hereda_permisos = true.
 * cal_carpetas.fuente_permisos_id guarda la carpeta (ella misma o un ancestro) cuyos permisos la
 * gobiernan: dato derivado que mantiene ResolvedorPermisos al romper/restaurar herencia y al mover.
 *
 * cal_auditoria no lleva llaves foráneas a propósito: el rastro debe sobrevivir al borrado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cal_area_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained('sgrh_areas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('rol', ['consulta', 'editor', 'responsable'])->default('consulta');
            $table->timestamps();
            $table->unique(['area_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('cal_carpetas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->foreignId('parent_id')->nullable()->constrained('cal_carpetas')->restrictOnDelete();
            $table->string('path', 500)->default('/')->comment('Ruta materializada: /1/5/12/');
            $table->unsignedSmallInteger('nivel')->default(0);
            $table->boolean('hereda_permisos')->default(true)->comment('false = permisos propios (las raíces siempre)');
            $table->unsignedBigInteger('fuente_permisos_id')->nullable()->comment('Carpeta cuyos permisos aplican (ella o un ancestro)');
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['parent_id', 'nombre']);
            $table->index('path');
            $table->index('fuente_permisos_id');
        });

        Schema::create('cal_tipos_documentales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->string('codigo', 10)->unique();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('cal_series', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('codigo', 20)->unique();
            $table->foreignId('parent_id')->nullable()->comment('Serie padre (si es subserie)')
                ->constrained('cal_series')->restrictOnDelete();
            $table->unsignedSmallInteger('retencion_anios')->nullable();
            $table->unsignedBigInteger('corr_trd_id')->nullable()->comment('Enlace opcional a la TRD de Correspondencia');
            $table->foreign('corr_trd_id')->references('id_trd')->on('corr_trd')->nullOnDelete();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('cal_estados_documento', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60)->unique();
            $table->string('codigo', 20)->unique();
            $table->string('color', 20)->default('secondary')->comment('Color del badge (Bootstrap)');
            $table->boolean('es_vigente')->default(false)->comment('Suma en el ranking de búsqueda');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('cal_documentos', function (Blueprint $table) {
            $table->id();
            $table->string('radicado', 40)->unique();
            $table->foreignId('carpeta_id')->constrained('cal_carpetas')->restrictOnDelete();
            $table->boolean('hereda_permisos')->default(true)->comment('false = permisos propios en cal_permisos');
            $table->foreignId('area_id')->constrained('sgrh_areas')->restrictOnDelete();
            $table->foreignId('tipo_documental_id')->constrained('cal_tipos_documentales')->restrictOnDelete();
            $table->foreignId('serie_id')->nullable()->constrained('cal_series')->nullOnDelete();
            $table->foreignId('estado_id')->constrained('cal_estados_documento')->restrictOnDelete();
            $table->string('titulo', 255);
            $table->string('asunto', 255);
            $table->text('descripcion')->nullable();
            $table->date('fecha_documento');
            $table->string('emisor', 200)->nullable();
            $table->string('destinatario', 200)->nullable();
            $table->string('tercero', 200)->nullable();
            $table->string('referencia_externa', 100)->nullable();
            $table->date('fecha_vencimiento')->nullable();
            $table->unsignedSmallInteger('retencion_anios')->nullable();
            $table->text('observaciones')->nullable();
            $table->unsignedInteger('version_actual')->default(1);
            $table->mediumText('texto_busqueda')->nullable()->comment('Metadatos concatenados y normalizados');
            $table->enum('estado_indexacion', ['pendiente', 'procesando', 'indexado', 'error'])->default('pendiente');
            $table->text('error_indexacion')->nullable();
            $table->foreignId('subido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['area_id', 'estado_id']);
            $table->index('fecha_documento');
            $table->index('fecha_vencimiento');
            $table->index('referencia_externa');
            $table->fullText('texto_busqueda');
        });

        // Consecutivo del radicado por área + tipo + año. Se bloquea la fila (SELECT … FOR UPDATE)
        // dentro de la transacción para que dos cargas simultáneas no obtengan el mismo número.
        Schema::create('cal_radicado_consecutivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained('sgrh_areas')->cascadeOnDelete();
            $table->foreignId('tipo_documental_id')->constrained('cal_tipos_documentales')->cascadeOnDelete();
            $table->unsignedSmallInteger('anio');
            $table->unsignedInteger('ultimo')->default(0);
            $table->timestamps();
            $table->unique(['area_id', 'tipo_documental_id', 'anio'], 'cal_radicado_unico');
        });

        Schema::create('cal_versiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->constrained('cal_documentos')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('nombre_original', 255);
            $table->string('disco', 30);
            $table->string('ruta', 500)->comment('Ruta interna en el disco; nunca se expone');
            $table->string('mime', 100);
            $table->unsignedBigInteger('tamano');
            $table->char('hash_sha256', 64);
            $table->unsignedInteger('paginas')->nullable();
            $table->json('metadatos')->nullable()->comment('Metadatos técnicos del PDF');
            $table->foreignId('subido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['documento_id', 'version']);
            $table->index('hash_sha256');
        });

        Schema::create('cal_fragmentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->constrained('cal_versiones')->cascadeOnDelete();
            $table->unsignedInteger('pagina');
            $table->unsignedInteger('orden')->default(0);
            $table->mediumText('contenido');
            $table->mediumText('contenido_normalizado');
            $table->index(['version_id', 'pagina']);
            $table->fullText('contenido_normalizado');
        });

        Schema::create('cal_etiquetas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60)->unique();
            $table->timestamps();
        });

        Schema::create('cal_documento_etiqueta', function (Blueprint $table) {
            $table->foreignId('documento_id')->constrained('cal_documentos')->cascadeOnDelete();
            $table->foreignId('etiqueta_id')->constrained('cal_etiquetas')->cascadeOnDelete();
            $table->primary(['documento_id', 'etiqueta_id']);
        });

        // Permisos propios de una carpeta o documento (solo de los que NO heredan). Sin llaves
        // foráneas polimórficas: al eliminar (soft delete) se conservan para poder restaurar; los
        // sujetos que desaparecen se limpian con docs:limpiar-huerfanos.
        Schema::create('cal_permisos', function (Blueprint $table) {
            $table->id();
            $table->string('permisible_type', 20)->comment('carpeta | documento');
            $table->unsignedBigInteger('permisible_id');
            $table->string('sujeto_type', 20)->comment('area | usuario | todos');
            $table->unsignedBigInteger('sujeto_id')->default(0)->comment('0 cuando el sujeto es «todos»');
            $table->unsignedTinyInteger('nivel')->comment('1 ver · 2 descargar · 3 editar · 4 eliminar · 5 administrar');
            $table->foreignId('asignado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['permisible_type', 'permisible_id', 'sujeto_type', 'sujeto_id'], 'cal_permisos_unico');
            $table->index(['sujeto_type', 'sujeto_id']);
        });

        Schema::create('cal_historial_cambios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->constrained('cal_documentos')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('campo', 60);
            $table->text('valor_anterior')->nullable();
            $table->text('valor_nuevo')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['documento_id', 'created_at']);
        });

        Schema::create('cal_auditoria', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('accion', 40);
            $table->unsignedBigInteger('documento_id')->nullable();
            $table->unsignedBigInteger('carpeta_id')->nullable();
            $table->json('detalle')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['accion', 'created_at']);
            $table->index('documento_id');
            $table->index('carpeta_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        foreach ([
            'cal_auditoria', 'cal_historial_cambios', 'cal_permisos', 'cal_documento_usuario', 'cal_documento_area',
            'cal_documento_etiqueta', 'cal_etiquetas', 'cal_fragmentos', 'cal_versiones',
            'cal_radicado_consecutivos', 'cal_documentos', 'cal_estados_documento', 'cal_series',
            'cal_tipos_documentales', 'cal_carpetas', 'cal_area_usuario',
        ] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
