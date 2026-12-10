<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->constrained('product_versions')->cascadeOnDelete();
            $table->foreignId('segment_id')->constrained('segments')->restrictOnDelete();
            $table->text('needs');
            $table->json('demand_assumptions')->nullable();
            $table->string('source_type', 40)->default('simulation');
            $table->string('evidence_ref')->nullable();
            $table->timestamps();
        });

        Schema::create('product_designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->unique()->constrained('product_versions')->cascadeOnDelete();
            $table->text('concept');
            $table->text('usp');
            $table->text('value_proposition');
            $table->json('journey')->nullable();
            $table->json('innovation')->nullable();
            $table->string('prototype_ref')->nullable();
            $table->string('prototype_image')->nullable();
            $table->json('resource_analysis')->nullable();
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->constrained('product_versions')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('duration_min');
            $table->unsignedInteger('planned_pax');
            $table->json('service_inclusions')->nullable();
            $table->timestamps();
        });

        Schema::create('itinerary_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->foreignId('stakeholder_id')->nullable()->constrained('stakeholders')->nullOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('activity');
            $table->unsignedInteger('duration_min');
            $table->unsignedInteger('capacity_limit');
            $table->string('location');
            $table->timestamps();

            $table->unique(['package_id', 'sequence']);
        });

        Schema::create('cost_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->foreignId('stakeholder_id')->nullable()->constrained('stakeholders')->nullOnDelete();
            $table->string('label');
            $table->string('cost_type', 20); // fixed | variable
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('quantity', 10, 2)->default(1);
            $table->string('unit', 40)->default('unit');
            $table->timestamps();
        });

        Schema::create('pricing_scenarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('pax');
            $table->decimal('selling_price', 15, 2);
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->decimal('promo_cost', 15, 2)->default(0);
            $table->json('assumptions')->nullable();
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->string('channel', 100);
            $table->decimal('budget', 15, 2);
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('booking_interests')->default(0);
            $table->string('source_type', 40)->default('simulation');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('pricing_scenarios');
        Schema::dropIfExists('cost_items');
        Schema::dropIfExists('itinerary_items');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('product_designs');
        Schema::dropIfExists('market_analyses');
    }
};
