<?php

namespace Modules\Management\Dashboard\Actions;

use App\Support\CurrentPackage;
use App\Support\Estate;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Management\EstateManagement\Agent\Database\Models\Model as Agent;
use Modules\Management\EstateManagement\Inquiry\Database\Models\Model as Inquiry;
use Modules\Management\EstateManagement\Project\Database\Models\Model as Project;
use Modules\Management\EstateManagement\Property\Database\Models\Model as Property;

/**
 * The first page of a company's panel (resources/js/backend/Views/Management/Dashboard).
 * A part that is closed in the package or for this user is not in the answer at all.
 */
class GetAllDashboardData
{
    private const TIMEZONE = 'Asia/Dhaka';

    public static function execute(Request $request)
    {
        $role = auth('api')->user()?->role()->with('permissions')->first();
        // The package is asked first, then the role; serial_no 1 is the owner (the same rule as CheckPermission)
        $sees = fn (string $module) => CurrentPackage::allows("$module-view") && $role && ($role->serial_no == 1 || $role->hasPermission("$module-view"));
        $data = [];

        if ($sees('property')) {
            $data['properties'] = [
                'states' => Property::active()->selectRaw("coalesce(availability, 'available') as state, count(*) as n")->groupBy('state')->pluck('n', 'state'),
                'sale'   => Property::active()->whereNotIn('availability', Estate::CLOSED)->where('purpose', 'sale')->count(),
                'rent'   => Property::active()->whereNotIn('availability', Estate::CLOSED)->where('purpose', 'rent')->count(),
            ];
        }
        if ($sees('project')) {
            $data['projects'] = Project::active()->count();
        }
        if ($sees('agent')) {
            $data['agents'] = Agent::active()->count();
        }
        if ($sees('inquiry')) {
            $today = Carbon::now(self::TIMEZONE)->startOfDay();
            $row   = fn ($i) => [
                'slug' => $i->slug, 'name' => $i->name, 'phone' => $i->phone, 'type' => $i->inquiry_type, 'stage' => $i->lead_stage ?: 'new',
                'about' => $i->propertyId?->title ?? $i->projectId?->title, 'visit' => $i->visit_date ? substr((string) $i->visit_date, 0, 10) : null, 'at' => $i->created_at?->toIso8601String(),
            ];
            $data['inquiries'] = [
                'month'  => Inquiry::active()->where('created_at', '>=', $today->copy()->subDays(29)->utc())->count(),
                'stages' => Inquiry::active()->selectRaw("coalesce(lead_stage, 'new') as stage, count(*) as n")->groupBy('stage')->pluck('n', 'stage'),
                'latest' => Inquiry::active()->with(['propertyId', 'projectId'])->latest('id')->limit(8)->get()->map($row),
                'visits' => Inquiry::active()->with(['propertyId', 'projectId'])->whereNotIn('lead_stage', ['won', 'lost'])->whereDate('visit_date', '>=', $today->toDateString())->orderBy('visit_date')->limit(6)->get()->map($row),
            ];
        }

        return entityResponse($data);
    }
}
