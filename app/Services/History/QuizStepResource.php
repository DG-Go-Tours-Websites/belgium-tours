<?php

namespace App\Services\History;

use App\Http\Controllers\Admin\QuizController;
use App\Models\QuizStep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

/** A quiz question together with its answers. */
class QuizStepResource extends ModelResource
{
    public string $type = 'quiz_step';

    public string $area = 'Quiz';

    public string $typeLabel = 'Quiz step';

    public string $model = QuizStep::class;

    protected string $titleColumn = 'question';

    protected function labels(): array
    {
        return ['options' => 'Answers', 'key' => 'Internal name'];
    }

    public function fixed(): array
    {
        return ['_trashed', 'key'];
    }

    protected function values(Model $record): array
    {
        return [
            'question' => $record->question, 'type' => $record->type, 'key' => $record->key,
            'sort' => (int) $record->sort, 'active' => (bool) $record->active,
            'options' => $record->options()->reorder('id')->get()->map(fn ($o) => [
                'id' => $o->id, 'label' => $o->label, 'value' => $o->value, 'icon' => $o->icon, 'sort' => (int) $o->sort, 'active' => (bool) $o->active,
            ])->all(),
        ];
    }

    protected function apply(Model $record, array $data, array $chosen): void
    {
        $rules = QuizController::stepRules();
        foreach (QuizController::optionRules() as $field => $rule) {
            $rules['options.*.'.$field] = $rule;
        }
        $valid = Validator::make($data, $rules)->validate();
        $record->fill(['question' => $valid['question'], 'type' => $valid['type'], 'sort' => $data['sort'] ?? 0, 'active' => (bool) $data['active']])->save();

        if (in_array('options', $chosen, true)) {
            $have = $record->options()->get()->keyBy('id');
            foreach ($data['options'] ?? [] as $option) {
                $values = array_intersect_key($option, array_flip(['label', 'value', 'icon', 'sort', 'active']));
                $row = $have->pull($option['id']);
                $row ? $row->update($values) : $record->options()->create($values);
            }
            $have->each->delete();
        }
    }
}
