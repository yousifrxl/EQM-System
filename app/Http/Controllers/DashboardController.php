<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\MaintenanceRequest;
use App\Models\SparePart;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $reports): View
    {
        $isOfficer = $request->user()->hasRole(Role::MaintenanceOfficer);

        return view('dashboard', [
            ...$reports->dashboard(),
            'isOfficer' => $isOfficer,
            'waiting' => $isOfficer ? [
                'review' => MaintenanceRequest::whereIn('status', [RequestStatus::Submitted, RequestStatus::UnderReview])->count(),
                'close' => MaintenanceRequest::where('status', RequestStatus::Complete)->count(),
                'stock' => SparePart::lowStock()->count(),
            ] : [],
        ]);
    }
}
