<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('market_analyses', function (Blueprint $table) {
            $table->string('evidence_file')->nullable()->after('evidence_ref');
        });

        Schema::table('product_designs', function (Blueprint $table) {
            $table->string('prototype_file')->nullable()->after('prototype_ref');
        });

        Schema::table('sop_items', function (Blueprint $table) {
            $table->string('evidence_file')->nullable()->after('evidence_ref');
        });

        Schema::table('risks', function (Blueprint $table) {
            $table->string('evidence_file')->nullable()->after('evidence_ref');
        });

        Schema::table('improvement_actions', function (Blueprint $table) {
            $table->string('evidence_file')->nullable()->after('evidence_ref');
        });
    }

    public function down(): void
    {
        Schema::table('improvement_actions', fn (Blueprint $t) => $t->dropColumn('evidence_file'));
        Schema::table('risks', fn (Blueprint $t) => $t->dropColumn('evidence_file'));
        Schema::table('sop_items', fn (Blueprint $t) => $t->dropColumn('evidence_file'));
        Schema::table('product_designs', fn (Blueprint $t) => $t->dropColumn('prototype_file'));
        Schema::table('market_analyses', fn (Blueprint $t) => $t->dropColumn('evidence_file'));
    }
};
