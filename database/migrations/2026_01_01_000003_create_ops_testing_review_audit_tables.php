<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->foreignId('itinerary_item_id')->nullable()->constrained('itinerary_items')->nullOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('touchpoint');
            $table->text('frontstage');
            $table->text('backstage');
            $table->text('support')->nullable();
            $table->timestamps();
        });

        Schema::create('sop_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->foreignId('service_step_id')->nullable()->constrained('service_steps')->nullOnDelete();
            $table->string('title');
            $table->boolean('mandatory')->default(true);
            $table->string('status', 30)->default('pending'); // pending | completed | verified
            $table->string('evidence_ref')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('risks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->foreignId('sop_item_id')->nullable()->constrained('sop_items')->nullOnDelete();
            $table->text('description');
            $table->unsignedTinyInteger('likelihood');
            $table->unsignedTinyInteger('impact');
            $table->text('mitigation');
            $table->unsignedTinyInteger('residual_likelihood');
            $table->unsignedTinyInteger('residual_impact');
            $table->text('contingency')->nullable();
            $table->string('status', 30)->default('open'); // open | mitigated | accepted
            $table->string('evidence_ref')->nullable();
            $table->timestamps();
        });

        Schema::create('readiness_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->string('scope', 30); // pilot | launch
            $table->string('result', 20); // pass | fail
            $table->json('criteria_snapshot');
            $table->foreignId('checked_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('checked_at');
            $table->string('evidence_ref')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->constrained('product_versions')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->foreignId('evaluator_id')->constrained('users')->restrictOnDelete();
            $table->string('scope', 30); // pilot | launch
            $table->string('decision', 30); // approved | rejected | revoked
            $table->text('notes')->nullable();
            $table->json('scope_limits')->nullable();
            $table->json('criteria_snapshot');
            $table->timestamp('reviewed_at');
            $table->timestamps();
        });

        Schema::create('market_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->foreignId('pilot_review_id')->constrained('reviews')->restrictOnDelete();
            $table->string('title');
            $table->string('status', 30)->default('draft'); // draft | open | closed
            $table->string('source_type', 40)->default('simulation');
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->json('instrument_schema');
            $table->timestamps();
        });

        Schema::create('test_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('market_test_id')->constrained('market_tests')->cascadeOnDelete();
            $table->string('token_hash', 128)->unique();
            $table->text('token_encrypted')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('feedback_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('market_test_id')->constrained('market_tests')->cascadeOnDelete();
            $table->foreignId('token_id')->unique()->constrained('test_tokens')->cascadeOnDelete();
            $table->string('source_type', 40)->default('simulation');
            $table->timestamp('submitted_at');
            $table->decimal('satisfaction', 4, 2);
            $table->decimal('perceived_value', 4, 2);
            $table->decimal('revisit_intention', 4, 2);
            $table->text('comments')->nullable();
            $table->timestamps();
        });

        Schema::create('feedback_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_id')->constrained('feedback_responses')->cascadeOnDelete();
            $table->string('attribute_key', 80);
            $table->unsignedTinyInteger('importance');
            $table->unsignedTinyInteger('performance');
            $table->text('answer_text')->nullable();
            $table->timestamps();

            $table->unique(['response_id', 'attribute_key']);
        });

        Schema::create('benchmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->constrained('product_versions')->cascadeOnDelete();
            $table->string('case_name');
            $table->string('source_ref')->nullable();
            $table->json('criteria_scores');
            $table->text('gap_summary')->nullable();
            $table->string('source_type', 40)->default('simulation');
            $table->timestamps();
        });

        Schema::create('improvement_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->constrained('product_versions')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_type', 40)->default('feedback');
            $table->string('source_ref')->nullable();
            $table->text('action');
            $table->string('priority', 20)->default('medium');
            $table->date('due_date')->nullable();
            $table->string('status', 30)->default('open'); // open | in_progress | done
            $table->string('evidence_ref')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('version_id')->nullable()->constrained('product_versions')->nullOnDelete();
            $table->string('action', 100);
            $table->string('object_type', 80);
            $table->unsignedBigInteger('object_id')->nullable();
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('improvement_actions');
        Schema::dropIfExists('benchmarks');
        Schema::dropIfExists('feedback_answers');
        Schema::dropIfExists('feedback_responses');
        Schema::dropIfExists('test_tokens');
        Schema::dropIfExists('market_tests');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('readiness_checks');
        Schema::dropIfExists('risks');
        Schema::dropIfExists('sop_items');
        Schema::dropIfExists('service_steps');
    }
};
