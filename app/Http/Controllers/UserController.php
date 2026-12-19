<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isOwner(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'owner',
            'is_active' => true,
        ]);
        $user->update(['tenant_id' => $user->id]);

        return to_route('settings')->with('success', 'تمت إضافة حساب مالك مستقل.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()?->isOwner(), 403);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        if (! $validated['is_active'] && $user->isOwner()) {
            abort_if(User::where('role', 'owner')->where('is_active', true)->count() <= 1, 422, 'يجب أن يبقى حساب مالك نشط واحد على الأقل.');
        }

        $user->update($validated);

        return to_route('settings')->with('success', 'تم تحديث حساب الموظف.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()?->isOwner(), 403);
        abort_if($user->is($request->user()), 422, 'لا يمكنك حذف حسابك الحالي.');
        abort_if($user->isOwner() && User::where('role', 'owner')->count() <= 1, 422, 'لا يمكن حذف آخر حساب مالك.');

        $user->delete();

        return to_route('settings')->with('success', 'تم حذف حساب الموظف.');
    }
}
