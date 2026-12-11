<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\History\History;
use App\Services\History\ModelResource;
use App\Services\History\Trash;
use App\Services\Security\Passkeys;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Admin > Trash: bring a deleted item back, or delete it for good after confirming who you are again. */
class TrashController extends Controller
{
    public function index()
    {
        return view('admin.trash.index', ['items' => Trash::items(), 'hasPasskey' => auth()->user()->passkeys()->exists()]);
    }

    public function restore(Request $request, string $type, int $id, History $history)
    {
        [$resource, $record] = $this->item($type, $id);
        $input = $request->validate(['slug' => ['nullable', 'string', 'max:160']]);
        $title = $resource->title($record);

        try {
            $history->track($type, $record, fn () => $resource->restore($record, [], [], $input), 'restored');
        } catch (ValidationException $e) {
            // Remember which row it was, so its "new URL name" box can be shown.
            return redirect()->route('admin.trash.index')->withErrors($e->errors())->with('conflict', "$type:$id");
        }

        return redirect()->route('admin.trash.index')->with('status', "\"$title\" restored.");
    }

    public function destroy(Request $request, string $type, int $id, Trash $trash, Passkeys $passkeys)
    {
        [$resource, $record] = $this->item($type, $id);
        $this->confirmIdentity($request, $passkeys);
        $title = $resource->title($record);
        $trash->purge($resource, $record);

        return redirect()->route('admin.trash.index')->with('status', "\"$title\" deleted permanently.");
    }

    public function passkeyOptions(Request $request, Passkeys $passkeys)
    {
        return response()->json($passkeys->loginOptions($request));
    }

    /** The password, or one of this admin's own passkeys. */
    private function confirmIdentity(Request $request, Passkeys $passkeys): void
    {
        if (! $request->filled('signature')) {
            $request->validate(['current_password' => ['required', 'current_password']], [
                'current_password.*' => 'Enter your password (or use your passkey) to delete permanently.',
            ]);

            return;
        }
        $data = $request->validate([
            'id' => ['required', 'string', 'max:2000'], 'clientDataJSON' => ['required', 'string', 'max:5000'],
            'authenticatorData' => ['required', 'string', 'max:5000'], 'signature' => ['required', 'string', 'max:2000'],
        ]);
        try {
            $user = $passkeys->authenticate($request, $data['id'], $data['clientDataJSON'], $data['authenticatorData'], $data['signature']);
        } catch (\Throwable) {
            $user = null;
        }
        if (! $user || ! $user->is($request->user())) {
            throw ValidationException::withMessages(['current_password' => 'That passkey was not accepted.']);
        }
    }

    /** @return array{0: ModelResource, 1: \Illuminate\Database\Eloquent\Model} */
    private function item(string $type, int $id): array
    {
        $resource = History::resource($type);
        abort_unless($resource?->trashable, 404);

        return [$resource, $resource->model::onlyTrashed()->findOrFail($id)];
    }
}
