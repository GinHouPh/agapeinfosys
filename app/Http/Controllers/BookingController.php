<?php

namespace App\Http\Controllers;

use App\Models\Crm\CrmBookingPage;
use App\Services\Crm\CrmBookingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private readonly CrmBookingService $bookingService) {}

    public function show(CrmBookingPage $bookingPage, Request $request): View
    {
        abort_unless($bookingPage->is_active, 404);
        $bookingPage->load('host');

        $selectedDate = (string) $request->query('date', now()->addDay()->toDateString());
        $slots = $this->bookingService->availableSlotsForDate($bookingPage, $selectedDate);

        return view('booking.show', [
            'page' => $bookingPage,
            'selectedDate' => $selectedDate,
            'slots' => $slots,
        ]);
    }

    public function slots(CrmBookingPage $bookingPage, Request $request): JsonResponse
    {
        abort_unless($bookingPage->is_active, 404);
        $date = (string) $request->query('date', now()->toDateString());

        return response()->json([
            'slots' => $this->bookingService->availableSlotsForDate($bookingPage, $date),
        ]);
    }

    public function reserve(CrmBookingPage $bookingPage, Request $request): RedirectResponse
    {
        abort_unless($bookingPage->is_active, 404);

        $validated = $request->validate([
            'guest_name' => ['required', 'string', 'max:255'],
            'guest_email' => ['required', 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'starts_at' => ['required', 'date'],
        ]);

        try {
            $booking = $this->bookingService->reserve($bookingPage, $validated);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('booking.show', $bookingPage->slug)
            ->with('status', "Confirmed! Booking reference: {$booking->booking_code} on {$booking->starts_at->format('d M Y, H:i')}.");
    }
}
