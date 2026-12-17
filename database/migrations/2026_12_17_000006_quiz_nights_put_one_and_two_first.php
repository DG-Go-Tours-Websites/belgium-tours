<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "1" and "2" were added by hand in Admin > Quiz and ended up after "14 or more", labelled just "1" and "2".
 * Puts the "How many nights?" choices in number order (1, 2, 3 ... 13, 14 or more) and gives those two the usual
 * labels ("1 night", "2 nights"). Only runs when 1 and 2 really sit after the 3; any other edited list is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $step = DB::table('quiz_steps')->where('key', 'nights')->first();
        if (! $step) {
            return;
        }
        $options = DB::table('quiz_options')->where('quiz_step_id', $step->id)->get();
        $one = $options->firstWhere('value', '1');
        $two = $options->firstWhere('value', '2');
        $three = $options->firstWhere('value', '3');
        if (! $one || ! $two || ! $three || ($one->sort < $three->sort && $two->sort < $three->sort)) {
            return;
        }
        if ($options->contains(fn ($o) => ! ctype_digit((string) $o->value))) {
            return; // a value that is not a plain number: the list was restructured by hand, leave it
        }

        foreach ($options->sortBy(fn ($o) => (int) $o->value)->values() as $i => $o) {
            DB::table('quiz_options')->where('id', $o->id)->update(['sort' => $i + 1]);
        }
        DB::table('quiz_options')->where('id', $one->id)->where('label', '1')->update(['label' => '1 night']);
        DB::table('quiz_options')->where('id', $two->id)->where('label', '2')->update(['label' => '2 nights']);
    }

    public function down(): void
    {
        // Nothing to undo: the order and labels are simply the intended ones.
    }
};
