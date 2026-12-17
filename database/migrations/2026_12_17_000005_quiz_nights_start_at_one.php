<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The quiz "How many nights?" list now starts at 1 night (it started at 3): adds "1 night" and "2 nights" in front.
 * Only done while the list is still the starter one (3 to 14, no 1 or 2), so a list edited in Admin > Quiz is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $step = DB::table('quiz_steps')->where('key', 'nights')->first();
        if (! $step) {
            return;
        }
        $values = DB::table('quiz_options')->where('quiz_step_id', $step->id)->pluck('value')->all();
        if (in_array('1', $values, true) || in_array('2', $values, true) || ! in_array('3', $values, true)) {
            return;
        }

        DB::table('quiz_options')->where('quiz_step_id', $step->id)->increment('sort', 2);
        $now = now();
        DB::table('quiz_options')->insert([
            ['quiz_step_id' => $step->id, 'label' => '1 night', 'value' => '1', 'icon' => null, 'sort' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['quiz_step_id' => $step->id, 'label' => '2 nights', 'value' => '2', 'icon' => null, 'sort' => 2, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        $step = DB::table('quiz_steps')->where('key', 'nights')->first();
        if (! $step) {
            return;
        }
        $removed = DB::table('quiz_options')->where('quiz_step_id', $step->id)->whereIn('value', ['1', '2'])->delete();
        if ($removed === 2) {
            DB::table('quiz_options')->where('quiz_step_id', $step->id)->decrement('sort', 2);
        }
    }
};
