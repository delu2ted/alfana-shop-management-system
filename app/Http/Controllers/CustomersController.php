<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\CustomerLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomersController extends Controller
{
    public function __construct(
        private PaymentService $paymentService,
        private CustomerLedgerService $ledgerService
    ) {}

    /**
     * Display customer directory.
     */
    public function index(Request $request)
    {
        $query = Customer::query()
            ->withCount('sales')
            ->withSum('ledgerEntries as total_debit', 'debit')
            ->withSum('ledgerEntries as total_credit', 'credit');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $customers = $query
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $totalCustomers = Customer::count();

        $activeCustomers = Customer::where('is_active', true)->count();

        $inactiveCustomers = Customer::where('is_active', false)->count();

        return view('customers.index', compact(
            'customers',
            'totalCustomers',
            'activeCustomers',
            'inactiveCustomers'
        ));
    }

    /**
     * Display customer registration form.
     */
    public function create()
    {
        return view('customers.create');
    }

    /**
     * Store a customer.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $customer = Customer::create([
            'name' => $validated['name'],
            'notes' => $validated['notes'] ?? null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Customer registered successfully.');
    }

    /**
     * Display customer account and transaction history.
     */
    public function show(Customer $customer)
    {
        $customer->load([
            'sales' => function ($query) {
                $query->latest('sold_at');
            },
            'payments' => function ($query) {
                $query->latest('paid_at');
            },
            'ledgerEntries' => function ($query) {
                $query->with(['sale', 'payment'])
                    ->orderByDesc('transaction_date')
                    ->orderByDesc('id');
            },
        ]);

        $balance = $this->ledgerService->getBalance($customer);

        $availableCredit = $this->ledgerService
            ->getAvailableCredit($customer);

        $totalPurchases = $customer->sales()
            ->where('status', 'completed')
            ->sum('total_amount');

        $outstandingBalance = $customer->sales()
            ->where('status', 'completed')
            ->get()
            ->sum(function ($sale) {
                return max(
                    0,
                    (float) $sale->total_amount -
                    (float) $sale->paymentAllocations()->sum('amount')
                );
            });

        $totalDeposits = $customer->payments()
            ->where('payment_type', 'deposit')
            ->sum('amount');

        return view('customers.show', compact(
            'customer',
            'balance',
            'availableCredit',
            'totalPurchases',
            'outstandingBalance',
            'totalDeposits'
        ));
    }

    /**
     * Display customer editing form.
     */
    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    /**
     * Update customer.
     */
    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $customer->update($validated);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Customer updated successfully.');
    }

    /**
     * Record a customer deposit.
     */
    public function storeDeposit(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,momo'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->paymentService->recordDeposit(
            $customer,
            $validated
        );

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Customer deposit recorded successfully.');
    }
}