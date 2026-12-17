<?php

namespace Tests\Feature;

use App\Models\QuizStep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "How many nights?" runs from 1 night up to "14 or more", in the quiz and in the quote popup. */
class QuizNightsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_the_quiz_nights_choices_start_at_one_and_end_with_14_or_more(): void
    {
        $options = QuizStep::where('key', 'nights')->firstOrFail()->options()->orderBy('sort')->get();

        $this->assertSame(range(1, 14), $options->pluck('value')->map(fn ($v) => (int) $v)->all());
        $this->assertSame('1 night', $options->first()->label);
        $this->assertSame('2 nights', $options[1]->label);
        $this->assertSame('13 nights', $options[12]->label);
        $this->assertSame('14 or more', $options->last()->label);
    }

    public function test_the_popup_and_form_nights_dropdown_lists_1_to_14_or_more(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('/<select id="[^"]*nights"[^>]*>(.*?)<\/select>/s', $html, $m);

        preg_match_all('/<option value="(\d+)">([^<]*)<\/option>/', $m[1], $o);
        $this->assertSame(range(1, 14), array_map('intval', $o[1]));
        $this->assertSame('14 or more', end($o[2]));
        $this->assertStringContainsString('<option value="">Not sure</option>', $m[1]);
    }

    public function test_the_migration_adds_one_and_two_nights_to_an_old_starter_list_and_leaves_edited_lists_alone(): void
    {
        $step = QuizStep::where('key', 'nights')->firstOrFail();
        $step->options()->whereIn('value', ['1', '2'])->delete();
        $step->options()->orderBy('sort')->get()->each(fn ($o, $i) => $o->update(['sort' => $i + 1]));

        $migration = require database_path('migrations/2026_12_17_000005_quiz_nights_start_at_one.php');
        $migration->up();

        $values = $step->options()->orderBy('sort')->pluck('value')->all();
        $this->assertSame(array_map('strval', range(1, 14)), $values);

        $migration->up(); // running again changes nothing
        $this->assertSame(14, $step->options()->count());

        // A list the client edited (no "3") is not touched.
        $step->options()->whereIn('value', ['1', '2', '3'])->delete();
        $migration->up();
        $this->assertSame(11, $step->options()->count());
    }

    public function test_one_and_two_added_by_hand_at_the_end_are_put_first_with_proper_labels(): void
    {
        $step = QuizStep::where('key', 'nights')->firstOrFail();
        // The live state: '1' and '2' typed in by hand, after '14 or more', labelled just '1' and '2'.
        $step->options()->whereIn('value', ['1', '2'])->delete();
        $step->options()->orderBy('sort')->get()->each(fn ($o, $i) => $o->update(['sort' => $i + 1]));
        $step->options()->create(['label' => '1', 'value' => '1', 'sort' => 13]);
        $step->options()->create(['label' => '2', 'value' => '2', 'sort' => 14]);

        $migration = require database_path('migrations/2026_12_17_000006_quiz_nights_put_one_and_two_first.php');
        $migration->up();

        $options = $step->options()->orderBy('sort')->get();
        $this->assertSame(range(1, 14), $options->pluck('value')->map(fn ($v) => (int) $v)->all());
        $this->assertSame(['1 night', '2 nights', '3 nights'], $options->take(3)->pluck('label')->all());
        $this->assertSame('14 or more', $options->last()->label);

        // Already in order: nothing changes, and the first migration leaves it alone too.
        $migration->up();
        $this->assertSame(range(1, 14), $step->options()->orderBy('sort')->pluck('value')->map(fn ($v) => (int) $v)->all());
    }
}
