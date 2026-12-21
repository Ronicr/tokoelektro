<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = ActivityLog::query()->with('user:id,name,role')
            ->when($request->filled('event'), fn ($q) => $q->where('event', 'like', '%'.$request->event.'%'))
            ->latest()->paginate(30)->withQueryString();
        return view('admin.activity-logs', compact('logs'));
    }
}