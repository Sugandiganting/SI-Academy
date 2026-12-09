<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('nik', 30)->nullable()->after('nis');
            $table->string('nationality', 60)->nullable()->after('birth_date');
            $table->string('religion', 30)->nullable()->after('nationality');
            $table->unsignedTinyInteger('child_number')->nullable()->after('religion');
            $table->unsignedTinyInteger('siblings_count')->nullable()->after('child_number');
            $table->text('allergies')->nullable()->after('address');
            $table->decimal('height_cm', 5, 1)->nullable()->after('allergies');
            $table->decimal('weight_kg', 5, 2)->nullable()->after('height_cm');
            $table->decimal('head_circumference_cm', 5, 1)->nullable()->after('weight_kg');
            $table->string('emergency_contact')->nullable()->after('head_circumference_cm');
            $table->string('emergency_relation', 60)->nullable()->after('emergency_contact');
        });

        Schema::table('guardians', function (Blueprint $table) {
            foreach (['father', 'mother'] as $p) {
                $table->string("{$p}_name")->nullable();
                $table->string("{$p}_phone", 30)->nullable();
                $table->string("{$p}_email")->nullable();
                $table->string("{$p}_occupation")->nullable();
                $table->string("{$p}_nik", 30)->nullable();
                $table->string("{$p}_education", 30)->nullable();
                $table->unsignedSmallInteger("{$p}_birth_year")->nullable();
            }
        });

        // Nama ayah/ibu kini disimpan di data orang tua (satu keluarga), bukan per siswa
        $hasParentNames = DB::table('students')->whereNotNull('father_name')->orWhereNotNull('mother_name')->exists();
        if ($hasParentNames) {
            foreach (DB::table('students')->whereNotNull('guardian_id')->get() as $s) {
                DB::table('guardians')->where('id', $s->guardian_id)->whereNull('father_name')->update(['father_name' => $s->father_name]);
                DB::table('guardians')->where('id', $s->guardian_id)->whereNull('mother_name')->update(['mother_name' => $s->mother_name]);
            }
        }
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['father_name', 'mother_name']);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('father_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->dropColumn(['nik', 'nationality', 'religion', 'child_number', 'siblings_count', 'allergies',
                'height_cm', 'weight_kg', 'head_circumference_cm', 'emergency_contact', 'emergency_relation']);
        });
        Schema::table('guardians', function (Blueprint $table) {
            foreach (['father', 'mother'] as $p) {
                $table->dropColumn(["{$p}_name", "{$p}_phone", "{$p}_email", "{$p}_occupation", "{$p}_nik", "{$p}_education", "{$p}_birth_year"]);
            }
        });
    }
};
