<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Version history, Trash (soft deletes) and the Admin / Editor roles. */
return new class extends Migration
{
    private const TRASHABLE = ['packages', 'tour_types', 'destinations', 'experiences', 'travel_styles', 'faqs', 'testimonials', 'posts', 'team_members', 'quiz_steps', 'code_snippets', 'media'];

    /** These have a unique URL name (or key), which a trashed row hands back so it can be used again. */
    private const SLUGGED = ['packages', 'tour_types', 'destinations', 'experiences', 'travel_styles', 'posts', 'quiz_steps'];

    public function up(): void
    {
        Schema::create('history_entries', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('admin_id')->nullable();   // no foreign key: history outlives the account
            $t->string('admin_name', 120);
            $t->string('admin_role', 10)->nullable();
            $t->string('action', 12)->index();
            $t->string('type', 30);
            $t->string('area', 40)->index();
            $t->string('item_id', 40)->nullable();
            $t->string('item_label', 255)->nullable()->index();
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->json('changed')->nullable();
            $t->string('ip', 64)->nullable();
            $t->unsignedBigInteger('restored_from_id')->nullable();
            $t->timestamp('created_at')->index();
            $t->index(['type', 'item_id']);
        });

        Schema::table('admin_users', fn (Blueprint $t) => $t->string('role', 10)->default('admin')->after('email'));

        foreach (self::TRASHABLE as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->softDeletes();
                if (in_array($table, self::SLUGGED, true)) {
                    $t->string('trashed_slug')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::TRASHABLE as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(in_array($table, self::SLUGGED, true) ? ['deleted_at', 'trashed_slug'] : ['deleted_at']));
        }
        Schema::table('admin_users', fn (Blueprint $t) => $t->dropColumn('role'));
        Schema::dropIfExists('history_entries');
    }
};
