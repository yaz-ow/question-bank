<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;

class AccountDeletionController extends Controller
{
    public function destroyStudent(Request $request, User $user): RedirectResponse
    {
        return $this->destroy($request, $user, 'student');
    }

    public function destroyInstructor(Request $request, User $user): RedirectResponse
    {
        return $this->destroy($request, $user, 'instructor');
    }

    private function destroy(Request $request, User $user, string $role): RedirectResponse
    {
        $this->authorize('admin', User::class);
        abort_unless($user->role === $role, 404);

        $validator = Validator::make($request->all(), [
            'instructor_creation_code' => ['required', 'string', 'max:255'],
        ], [
            'instructor_creation_code.required' => 'رمز المؤسس مطلوب لتأكيد الحذف',
            'instructor_creation_code.string' => 'رمز المؤسس غير صحيح',
            'instructor_creation_code.max' => 'رمز المؤسس غير صحيح',
        ]);
        // Return errors without flashing the secret into session input or page props.
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $code = config('admin.creation_code');
        if (empty($code) || ! hash_equals((string) $code, $request->input('instructor_creation_code'))) {
            return back()->withErrors(['instructor_creation_code' => 'رمز المؤسس غير صحيح']);
        }

        DB::transaction(function () use ($user, $role) {
            $account = User::whereKey($user->id)->where('role', $role)->lockForUpdate()->firstOrFail();

            Password::deleteToken($account);
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table', 'sessions'))
                    ->where('user_id', $account->id)->delete();
            }

            // Foreign keys cascade student attempts and answers, but only unassign instructor courses.
            $account->delete();
        }, 3);

        if ($role === 'student') {
            return redirect()->route('admin.students.index')
                ->with('success', 'تم حذف حساب الطالب وجميع محاولاته ونتائجه بنجاح');
        }

        return redirect()->route('admin.instructors.index')
            ->with('success', 'تم حذف حساب المدرّس بنجاح');
    }
}
