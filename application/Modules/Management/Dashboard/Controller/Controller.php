<?php

namespace Modules\Management\Dashboard\Controller;

use Modules\Management\Dashboard\Actions\GetAllDashboardData;

use App\Http\Controllers\Controller as ControllersController;


class Controller extends ControllersController
{

    public function GetAllDashboardData(\Illuminate\Http\Request $request)
    {

        $data = GetAllDashboardData::execute($request);
        return $data;
    }

}