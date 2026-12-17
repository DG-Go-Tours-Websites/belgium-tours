<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The SMS consent is its own checkbox now: stored apart from the Terms and Privacy consent.
 * Enquiries sent before the split ticked ONE box whose wording already included the SMS consent, so they are marked
 * as SMS-consented with that exact wording; only enquiries whose stored wording really contains it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $t) {
            $t->boolean('sms_consent')->default(false)->after('consent_at');
            $t->text('sms_consent_text')->nullable()->after('sms_consent');
            $t->timestamp('sms_consent_at')->nullable()->after('sms_consent_text');
        });

        DB::table('enquiries')
            ->where('consent_given', true)
            ->where('consent_text', 'like', '%receive SMS messages%')
            ->update(['sms_consent' => true, 'sms_consent_text' => DB::raw('consent_text'), 'sms_consent_at' => DB::raw('consent_at')]);
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $t) {
            $t->dropColumn(['sms_consent', 'sms_consent_text', 'sms_consent_at']);
        });
    }
};
