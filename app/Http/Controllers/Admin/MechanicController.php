<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Ops\MechanicRequest;
use App\Models\Mechanic;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class MechanicController extends Controller
{
    public function index(Request $request)
    {
        $live = [BookingStatus::Cancelled->value, BookingStatus::Rejected->value];
        $mechanics = Mechanic::query()
            ->withCount([
                'serviceBookings as today_count' => fn ($q) => $q->whereDate('scheduled_date', today())->whereNotIn('status', $live),
                'serviceBookings as upcoming_count' => fn ($q) => $q->whereDate('scheduled_date', '>=', today())->whereNotIn('status', $live),
                'serviceBookings as active_jobs' => fn ($q) => $q->whereIn('service_status', [ServiceStatus::InProgress->value, ServiceStatus::QualityCheck->value]),
                'serviceBookings as completed_count' => fn ($q) => $q->where('status', BookingStatus::Completed->value),
            ])
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.trim($request->string('q')).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('specialty', 'like', $t)->orWhere('phone', 'like', $t));
            })
            ->orderByDesc('is_active')->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.mechanics.index', compact('mechanics'));
    }

    public function create()
    {
        return view('admin.mechanics.form', ['mechanic' => new Mechanic(['is_active' => true])]);
    }

    public function store(MechanicRequest $request)
    {
        $m = Mechanic::create($request->validated());
        AuditLogger::log('mechanic.created', $m);

        return redirect()->route('admin.mechanics.index')->with('success', 'Mechanic added.');
    }

    public function edit(Mechanic $mechanic)
    {
        return view('admin.mechanics.form', compact('mechanic'));
    }

    public function update(MechanicRequest $request, Mechanic $mechanic)
    {
        $mechanic->update($request->validated());
        AuditLogger::log('mechanic.updated', $mechanic);

        return redirect()->route('admin.mechanics.index')->with('success', 'Mechanic updated.');
    }

    public function destroy(Mechanic $mechanic)
    {
        if ($mechanic->serviceBookings()->exists()) {
            $mechanic->update(['is_active' => false]);

            return back()->with('warning', 'Mechanic has booking history, so they were deactivated instead of deleted.');
        }
        $mechanic->delete();
        AuditLogger::log('mechanic.deleted', $mechanic);

        return back()->with('success', 'Mechanic deleted.');
    }
}
