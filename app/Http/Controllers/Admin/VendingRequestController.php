<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VendingRequest\StoreVendingRequestRequest;
use App\Http\Requests\Admin\VendingRequest\UpdateVendingRequestDetailsRequest;
use App\Http\Requests\VendingRequest\UpdateVendingRequestRequest;
use App\Models\LocationType;
use App\Models\VendingRequest;
use App\Services\VendingRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendingRequestController extends Controller
{
    public function __construct(private VendingRequestService $vendingRequests) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $status = is_string($status) && $status !== '' && $status !== 'all'
            ? $status
            : null;
        $sale = $request->query('sale');
        $sale = is_string($sale) && $sale !== '' && $sale !== 'all'
            ? $sale
            : null;

        return Inertia::render('admin/vending-requests/index', [
            'requests' => $this->vendingRequests->paginate($search, $status, $sale),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'sale' => $sale,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/vending-requests/create', [
            'defaultPrice' => (int) config('leads.price'),
            ...$this->formOptions(),
        ]);
    }

    public function edit(VendingRequest $vendingRequest): Response
    {
        $this->vendingRequests->prepareForAdminShow($vendingRequest);

        return Inertia::render('admin/vending-requests/edit', [
            'vendingRequest' => $vendingRequest,
            ...$this->formOptions($vendingRequest),
        ]);
    }

    public function updateDetails(
        UpdateVendingRequestDetailsRequest $request,
        VendingRequest $vendingRequest,
    ): RedirectResponse {
        $this->vendingRequests->updateDetails($vendingRequest, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lead details updated.']);

        return redirect()->route('admin.vending-requests.show', $vendingRequest);
    }

    public function store(StoreVendingRequestRequest $request): RedirectResponse
    {
        $vendingRequest = $this->vendingRequests->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Vending request created.']);

        return redirect()->route('admin.vending-requests.show', $vendingRequest);
    }

    public function show(VendingRequest $vendingRequest): Response
    {
        $leadBuyer = $this->vendingRequests->prepareForAdminShow($vendingRequest);

        return Inertia::render('admin/vending-requests/show', [
            'vendingRequest' => $vendingRequest,
            'leadBuyer' => $leadBuyer,
        ]);
    }

    public function update(
        UpdateVendingRequestRequest $request,
        VendingRequest $vendingRequest,
    ): RedirectResponse {
        $this->vendingRequests->update($vendingRequest, $request->validated());

        $message = $request->exists('price') && ! $request->exists('status')
            ? 'Lead price updated.'
            : 'Request updated.';

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return redirect()->back();
    }

    public function destroy(VendingRequest $vendingRequest): RedirectResponse
    {
        $this->vendingRequests->delete($vendingRequest);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Request deleted.']);

        return redirect()->route('admin.vending-requests.index');
    }

    /**
     * The choices of the request form. When editing, the lead's saved values are offered too, even
     * if they are no longer in the current lists.
     *
     * @return array<string, list<string>>
     */
    private function formOptions(?VendingRequest $lead = null): array
    {
        $with = fn (array $options, array $saved): array => array_values(array_unique([
            ...$options,
            ...array_filter($saved),
        ]));

        $locationTypes = LocationType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name')
            ->all();

        return [
            'locationTypes' => $with($locationTypes, [$lead?->location_type]),
            'placements' => $with(VendingRequest::PLACEMENTS, [$lead?->placement]),
            'machineInterests' => $with(VendingRequest::MACHINE_INTERESTS, $lead?->machine_interests ?? []),
            'machineCounts' => $with(VendingRequest::MACHINE_COUNTS, [$lead?->machine_count]),
            'existingVending' => $with(VendingRequest::EXISTING_VENDING, [$lead?->existing_vending]),
            'yesNoOptions' => VendingRequest::YES_NO,
        ];
    }
}
