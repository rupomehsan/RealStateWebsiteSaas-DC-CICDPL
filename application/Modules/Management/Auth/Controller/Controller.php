<?php

namespace Modules\Management\Auth\Controller;

use Modules\Management\Auth\Actions\Login;
use Modules\Management\Auth\Actions\VerifyOtp;
use Modules\Management\Auth\Actions\SendOtp;
use Modules\Management\Auth\Actions\CheckUser;
use Modules\Management\Auth\Actions\AuthCheck;
use Modules\Management\Auth\Actions\ResetPassword;

use Modules\Management\Auth\Validations\LoginValidation;

use App\Http\Controllers\Controller as ControllersController;
use Illuminate\Http\Request;

class Controller extends ControllersController
{

    public function login(LoginValidation $request)
    {
        $data = Login::execute($request);
        return $data;
    }
    public function SendOtp(Request $request)
    {
        return SendOtp::execute($request);
    }
    public function VerifyOtp(Request $request)
    {
        return VerifyOtp::execute($request);
    }

    public function checkUser()
    {
        $data = CheckUser::execute();
        return $data;
    }
    public function authCheck()
    {
        $data = AuthCheck::execute();
        return $data;
    }
    public function ResetPassword(Request $request)
    {
        return ResetPassword::execute($request);
    }
}
