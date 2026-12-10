{{-- Password confirmation field. Pass a unique $id: several of these can be on one screen. --}}
<div>
    <label for="{{ $id }}" class="mb-1 block text-sm font-semibold">Your password</label>
    <input id="{{ $id }}" name="current_password" type="password" required autocomplete="current-password"
           class="block min-h-11 w-full max-w-xs rounded-xl border-2 border-slate/30 bg-white px-3.5 py-2 focus:border-ink focus:outline-none">
</div>
