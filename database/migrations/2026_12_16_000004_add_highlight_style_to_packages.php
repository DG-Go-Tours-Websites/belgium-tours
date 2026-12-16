<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('packages', 'highlight_style')) {
            Schema::table('packages', fn (Blueprint $t) => $t->string('highlight_style', 10)->default('cards')->after('highlights'));
        }
    }

    public function down(): void
    {
        Schema::table('packages', fn (Blueprint $t) => $t->dropColumn('highlight_style'));
    }
};
