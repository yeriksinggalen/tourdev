<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('region');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->text('description');
            $table->string('image_path')->nullable();
            $table->json('resource_inventory')->nullable();
            $table->timestamps();
        });

        Schema::create('segments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('needs');
            $table->json('characteristics')->nullable();
            $table->timestamps();
        });

        Schema::create('stakeholders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 80);
            $table->string('contact')->nullable();
            $table->json('services')->nullable();
            $table->timestamps();
        });

        Schema::create('system_parameters', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('label');
            $table->json('value');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->restrictOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('product_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('assignment_type', 40); // developer | evaluator
            $table->timestamps();

            $table->unique(['product_id', 'user_id']);
        });

        Schema::create('product_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('version_no');
            $table->string('status', 40)->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'version_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_versions');
        Schema::dropIfExists('product_members');
        Schema::dropIfExists('products');
        Schema::dropIfExists('system_parameters');
        Schema::dropIfExists('stakeholders');
        Schema::dropIfExists('segments');
        Schema::dropIfExists('destinations');
    }
};
