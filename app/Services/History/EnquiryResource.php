<?php

namespace App\Services\History;

use App\Models\Enquiry;

/** Enquiries are only logged (status and notes changes, deletion). No personal details are copied into the history. */
class EnquiryResource extends Resource
{
    public string $type = 'enquiry';

    public string $area = 'Enquiries';

    public string $typeLabel = 'Enquiry';

    public bool $restorable = false;

    public function find(?string $id): ?Enquiry
    {
        return $id === null ? null : Enquiry::find($id);
    }

    public function id(mixed $record): string
    {
        return (string) $record->id;
    }

    public function title(mixed $record): string
    {
        return 'Enquiry #'.$record->id;
    }

    public function secrets(): array
    {
        return ['notes'];
    }

    public function snapshot(mixed $record): array
    {
        return ['status' => Enquiry::STATUSES[$record->status] ?? $record->status, 'notes' => $record->notes];
    }
}
