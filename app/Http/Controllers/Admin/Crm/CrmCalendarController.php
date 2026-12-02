<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmActivity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CrmCalendarController extends Controller
{
    public function index(Request $request): View
    {
        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        try {
            $currentMonth = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $currentMonth = now()->startOfMonth();
        }

        $start = $currentMonth->copy()->startOfWeek();
        $end = $currentMonth->copy()->endOfMonth()->endOfWeek();

        $activities = CrmActivity::query()
            ->with(['assignee', 'subjectRecord'])
            ->where(function ($query) use ($start, $end): void {
                $query->whereBetween('due_at', [$start, $end])
                    ->orWhereBetween('start_at', [$start, $end]);
            })
            ->orderBy('due_at')
            ->orderBy('start_at')
            ->get();

        $eventsByDate = $activities->groupBy(function (CrmActivity $activity): string {
            $date = $activity->start_at ?? $activity->due_at;

            return $date ? $date->format('Y-m-d') : now()->format('Y-m-d');
        });

        return view('admin.crm.calendar.index', [
            'currentMonth' => $currentMonth,
            'start' => $start,
            'end' => $end,
            'eventsByDate' => $eventsByDate,
            'upcoming' => $activities->take(12),
        ]);
    }
}
