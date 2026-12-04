<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmBooking;
use App\Models\Crm\CrmBookingPage;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CrmBookingPageController extends Controller
{
    public function index(): View
    {
        $pages = CrmBookingPage::query()
            ->with('host')
            ->withCount('bookings')
            ->latest('id')
            ->get();

        $bookings = CrmBooking::query()
            ->with(['page', 'host', 'lead'])
            ->latest('starts_at')
            ->limit(25)
            ->get();

        return view('admin.crm.booking-pages.index', [
            'pages' => $pages,
            'bookings' => $bookings,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:crm_booking_pages,slug'],
            'description' => ['nullable', 'string'],
            'host_id' => ['required', 'exists:users,id'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:180'],
            'buffer_minutes' => ['required', 'integer', 'min:0', 'max:60'],
            'start_time' => ['required', 'string'],
            'end_time' => ['required', 'string'],
        ]);

        $slug = $validated['slug'] ? Str::slug($validated['slug']) : Str::slug($validated['title']).'-'.Str::lower(Str::random(4));
        $workingHours = [];
        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day) {
            $workingHours[$day] = [
                'enabled' => true,
                'start' => $validated['start_time'],
                'end' => $validated['end_time'],
            ];
        }

        CrmBookingPage::query()->create([
            'slug' => $slug,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'host_id' => $validated['host_id'],
            'duration_minutes' => $validated['duration_minutes'],
            'buffer_minutes' => $validated['buffer_minutes'],
            'working_hours' => $workingHours,
            'is_active' => true,
        ]);

        return back()->with('status', 'Booking page created.');
    }

    public function toggle(CrmBookingPage $bookingPage): RedirectResponse
    {
        $bookingPage->update(['is_active' => ! $bookingPage->is_active]);

        return back()->with('status', 'Booking page updated.');
    }

    public function destroy(CrmBookingPage $bookingPage): RedirectResponse
    {
        $bookingPage->delete();

        return back()->with('status', 'Booking page deleted.');
    }
}
