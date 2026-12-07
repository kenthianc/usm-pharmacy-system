<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePrescriptionRequest;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class PrescriptionController extends Controller
{
    /**
     * Display a listing of prescriptions.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Prescription::class);

        $status = $request->query('status');
        $search = $request->query('search');
        $scope = $request->query('scope', 'all');

        $query = Prescription::with(['patient.user', 'encodedBy', 'items.medicine'])
            ->latest();

        // Scope to user's encoded prescriptions if requested and not admin
        if ($scope === 'mine' && ! $request->user()->hasRole('admin')) {
            $query->where('encoded_by', $request->user()->id);
        }

        if ($status && in_array($status, ['pending', 'routed', 'dispensed', 'cancelled'], true)) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('doctor_name', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($patientQuery) use ($search) {
                        $patientQuery->where('id_number', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($userQuery) use ($search) {
                                $userQuery->where('name', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $prescriptions = $query->paginate(10)->withQueryString();

        $counts = [
            'all' => Prescription::count(),
            'pending' => Prescription::pending()->count(),
            'routed' => Prescription::routed()->count(),
            'dispensed' => Prescription::dispensed()->count(),
            'cancelled' => Prescription::cancelled()->count(),
        ];

        $patients = Patient::with('user')->get()->sortBy('name');
        $medicines = Medicine::with('stockBatches')->get()->map(function ($medicine) {
            return [
                'id' => $medicine->id,
                'name' => $medicine->name,
                'generic_name' => $medicine->generic_name,
                'unit' => $medicine->unit,
                'unit_price' => (float) $medicine->unit_price,
                'available_stock' => $medicine->available_stock,
            ];
        });

        return view('prescriptions.index', compact('prescriptions', 'status', 'search', 'scope', 'counts', 'patients', 'medicines'));
    }

    /**
     * Show the form for creating a new prescription.
     */
    public function create(): View
    {
        Gate::authorize('create', Prescription::class);

        $patients = Patient::with('user')->get()->sortBy('name');
        $medicines = Medicine::with('stockBatches')->get()->map(function ($medicine) {
            return [
                'id' => $medicine->id,
                'name' => $medicine->name,
                'generic_name' => $medicine->generic_name,
                'unit' => $medicine->unit,
                'unit_price' => (float) $medicine->unit_price,
                'available_stock' => $medicine->available_stock,
            ];
        });

        return view('prescriptions.create', compact('patients', 'medicines'));
    }

    /**
     * Store a newly created prescription in storage.
     */
    public function store(StorePrescriptionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $prescription = DB::transaction(function () use ($request, $validated) {
            $patientId = $validated['patient_id'] ?? null;

            // Handle inline patient registration if enabled
            if ($request->boolean('register_new_patient')) {
                $patientRole = Role::firstOrCreate(['name' => 'patient', 'guard_name' => 'web']);

                // Create associated user account
                $user = User::create([
                    'name' => $validated['new_patient_name'],
                    'email' => Str::slug($validated['new_id_number']).'@patient.usm.edu.ph',
                    'password' => Hash::make(Str::random(16)),
                    'role_id' => $patientRole->id,
                ]);
                $user->assignRole($patientRole);

                $patient = Patient::create([
                    'user_id' => $user->id,
                    'patient_type' => $validated['new_patient_type'],
                    'id_number' => $validated['new_id_number'],
                    'contact_number' => $validated['new_contact_number'] ?? null,
                ]);

                $patientId = $patient->id;
            }

            $prescription = Prescription::create([
                'patient_id' => $patientId,
                'admission_id' => $validated['admission_id'] ?? null,
                'encoded_by' => $request->user()->id,
                'doctor_name' => $validated['doctor_name'],
                'order_type' => $validated['order_type'] ?? 'inpatient',
                'room_bed_number' => $validated['room_bed_number'] ?? null,
                'status' => 'pending',
                'billing_status' => 'pending_payment',
            ]);

            foreach ($validated['items'] as $item) {
                $prescription->items()->create([
                    'medicine_id' => $item['medicine_id'],
                    'quantity' => $item['quantity'],
                    'dosage_instructions' => $item['dosage_instructions'],
                ]);
            }

            return $prescription;
        });

        return redirect()->route('prescriptions.show', $prescription)
            ->with('status', "Prescription #{$prescription->id} created successfully as Pending.");
    }

    /**
     * Display the specified prescription.
     */
    public function show(Prescription $prescription): View
    {
        Gate::authorize('view', $prescription);

        $prescription->load(['patient.user', 'encodedBy', 'items.medicine.stockBatches']);

        return view('prescriptions.show', compact('prescription'));
    }

    /**
     * Route the prescription to the Pharmacy queue.
     */
    public function routeToPharmacy(Request $request, Prescription $prescription): RedirectResponse
    {
        Gate::authorize('route', $prescription);

        if ($prescription->status !== 'pending') {
            return back()->withErrors(['error' => 'Only pending prescriptions can be routed to the pharmacy.']);
        }

        // Re-check medicine stock before routing
        $prescription->load('items.medicine.stockBatches');
        foreach ($prescription->items as $item) {
            $available = $item->medicine->available_stock;
            if ($item->quantity > $available) {
                return back()->withErrors([
                    'error' => "Cannot route to pharmacy: Insufficient stock for {$item->medicine->name}. Required: {$item->quantity}, Available: {$available}.",
                ]);
            }
        }

        if (! Prescription::query()->whereKey($prescription->id)->pending()->update(['status' => 'routed', 'routed_at' => now()])) {
            return back()->withErrors(['error' => 'Only pending prescriptions can be routed to the pharmacy.']);
        }

        return redirect()->route('prescriptions.show', $prescription)
            ->with('status', "Prescription #{$prescription->id} has been routed to the Pharmacy Queue.");
    }

    /**
     * Cancel a pending prescription.
     */
    public function cancel(Request $request, Prescription $prescription): RedirectResponse
    {
        Gate::authorize('cancel', $prescription);

        if ($prescription->status !== 'pending') {
            return back()->withErrors(['error' => 'Only pending prescriptions can be cancelled.']);
        }

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        if (! Prescription::query()->whereKey($prescription->id)->pending()->update([
            'status' => 'cancelled', 'cancellation_reason' => $validated['reason'],
        ])) {
            return back()->withErrors(['error' => 'Only pending prescriptions can be cancelled.']);
        }

        return redirect()->route('prescriptions.show', $prescription)
            ->with('status', "Prescription #{$prescription->id} has been cancelled.");
    }

    /**
     * Display a straightforward clinical inventory check view for nurses.
     */
    public function inventory(Request $request): View
    {
        Gate::authorize('viewAny', Prescription::class);

        $search = $request->query('search');
        $category = $request->query('category');
        $stockStatus = $request->query('stock_status', 'all');

        $query = Medicine::with(['stockBatches' => function ($q) {
            $q->where('expiry_date', '>=', now()->toDateString())
                ->where('quantity_remaining', '>', 0)
                ->orderBy('expiry_date', 'asc');
        }]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%");
            });
        }

        if ($category) {
            $query->where('category', $category);
        }

        $allMedicines = $query->orderBy('name')->get();

        $categories = Medicine::distinct()->pluck('category')->filter()->sort()->values();

        $allWithStock = Medicine::with('stockBatches')->get();
        $totalItems = $allWithStock->count();
        $inStockCount = $allWithStock->filter(fn ($m) => $m->available_stock > 20)->count();
        $lowStockCount = $allWithStock->filter(fn ($m) => $m->available_stock > 0 && $m->available_stock <= 20)->count();
        $outOfStockCount = $allWithStock->filter(fn ($m) => $m->available_stock === 0)->count();

        $medicines = $allMedicines->filter(function ($medicine) use ($stockStatus) {
            $stock = $medicine->available_stock;
            if ($stockStatus === 'in_stock') {
                return $stock > 20;
            }
            if ($stockStatus === 'low_stock') {
                return $stock > 0 && $stock <= 20;
            }
            if ($stockStatus === 'out_of_stock') {
                return $stock === 0;
            }

            return true;
        });

        return view('prescriptions.inventory', compact(
            'medicines',
            'categories',
            'search',
            'category',
            'stockStatus',
            'totalItems',
            'inStockCount',
            'lowStockCount',
            'outOfStockCount'
        ));
    }

    /**
     * Display a directory of registered patients for clinical staff.
     */
    public function patients(Request $request): View
    {
        Gate::authorize('viewAny', Prescription::class);

        $search = $request->query('search');
        $type = $request->query('type');

        $query = Patient::with(['user', 'prescriptions'])->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('id_number', 'like', "%{$search}%")
                    ->orWhere('contact_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($type && in_array($type, ['student', 'resident', 'faculty'], true)) {
            $query->where('patient_type', $type);
        }

        $patients = $query->paginate(10)->withQueryString();
        $totalPatients = Patient::count();
        $studentCount = Patient::where('patient_type', 'student')->count();
        $residentCount = Patient::whereIn('patient_type', ['resident', 'faculty'])->count();

        return view('prescriptions.patients', compact(
            'patients',
            'search',
            'type',
            'totalPatients',
            'studentCount',
            'residentCount'
        ));
    }
}
