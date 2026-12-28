<?php

namespace App\Http\Controllers;

use App\Enums\LogModule;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController
{
    public function index(Request $request): View
    {
        $module = LogModule::tryFrom($request->string('bidang')->toString());

        $logs = ActivityLog::with('project', 'actor')
            ->visibleTo($request->user())
            ->inModule($module)
            ->latest()
            ->latest('id')
            ->simplePaginate(50)
            ->withQueryString();

        return view('activity-log', ['logs' => $logs, 'module' => $module]);
    }
}
