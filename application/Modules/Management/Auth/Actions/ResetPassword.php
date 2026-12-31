<?php

namespace Modules\Management\Auth\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Management\UserManagement\User\Database\Models\Model as User;

class ResetPassword
{
    public static function execute(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email|max:150',
            'token'    => 'required|string|size:64',
            'password' => 'required|string|min:8|max:100|confirmed',
        ]);
        $user = User::where('status', 'active')->where('email', $data['email'])->first();

        if (!$user || !PasswordCode::matches($data['email'], $data['token'], true)) {
            return messageResponse('This request has expired. Ask for a new code.', [], 403, 'error');
        }

        $user->forceFill(['password' => Hash::make($data['password'])])->save();
        PasswordCode::rows($data['email'])->delete();
        DB::table('oauth_access_tokens')->where('user_id', $user->id)->update(['revoked' => 1]);     // whoever was logged in is out

        return messageResponse('Password Reset Successfully');
    }
}
