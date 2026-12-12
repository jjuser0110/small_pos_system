<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Support\SalesSummary;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Superadmin: each company's overall totals for a date range (orders, items sold,
 * sales, refunds, advances, expenses, net), grouped by branch. Clicking a company
 * shows that company's items one by one for the same dates.
 */
class CompanyReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $this->allowedUser();
        [$from, $to] = $this->dates($request);
        $request->validate(['branch_id' => 'nullable|integer']);

        // a branch manager is held to their own branch, whatever the filter says
        $branchId = $user->companyReportBranchId() ?? ($request->filled('branch_id') ? (int) $request->branch_id : null);

        $scope = function ($q) use ($branchId) {
            if ($branchId) {
                $q->where('branch_id', $branchId);
            }
            return $this->applyCompanyPick($q);
        };
        $summary = SalesSummary::build($from, $to, 'company_id', $scope);

        $companies = Company::withTrashed()->with('branch')->whereIn('id', $summary['rows']->pluck('id'))->get()->keyBy('id');
        $rows = $summary['rows']->map(function ($row) use ($companies) {
            $row->company = $companies[$row->id] ?? null;
            $row->branch_id = $row->company->branch_id ?? null;
            return $row;
        });

        // branch subtotals, in branch then company name order
        $groups = $rows->groupBy('branch_id')->map(function ($list, $branchId) {
            return (object) [
                'branch'    => $list->first()->company?->branch,
                'companies' => $list->sortBy(fn ($r) => $r->company->company_name ?? '')->values(),
                'total'     => (object) collect(['orders', 'items', 'sales', 'refunds', 'net_sales', 'advances', 'expenses', 'net'])
                    ->mapWithKeys(fn ($k) => [$k => round($list->sum($k), 2)])->all(),
            ];
        })->sortBy(fn ($g) => $g->branch->branch_name ?? '')->values();

        return view('company_report.index', [
            'from'     => $from,
            'to'       => $to,
            'groups'   => $groups,
            'total'    => $summary['total'],
            'branches' => $user->companyReportBranchId()
                ? Branch::whereKey($user->companyReportBranchId())->get()
                : Branch::orderBy('branch_name')->get(),
            'branchLocked' => $user->companyReportBranchId() !== null,
        ]);
    }

    /** One company's items for the dates. */
    public function show(Request $request, Company $company)
    {
        $user = $this->allowedUser();
        if (($branchId = $user->companyReportBranchId()) && (int) $company->branch_id !== $branchId) {
            abort(403, 'Access denied');
        }
        [$from, $to] = $this->dates($request);
        $summary = SalesSummary::build($from, $to, 'company_id', fn ($q) => $q->where('company_id', $company->id));

        return view('company_report.show', [
            'company' => $company->load('branch'),
            'from'    => $from,
            'to'      => $to,
            'total'   => $summary['total'],
            'items'   => SalesSummary::items($company->id, $from, $to),
        ]);
    }

    /** Superadmin, or a manager whose branch allows the Company Report. */
    private function allowedUser()
    {
        $user = auth()->user();
        if (!$user || !$user->canViewCompanyReport()) {
            abort(403, 'Access denied');
        }
        return $user;
    }

    /** From / to dates; this month so far when not given. */
    private function dates(Request $request): array
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
        ]);
        return [
            $request->filled('date_from') ? Carbon::parse($request->date_from) : Carbon::today()->startOfMonth(),
            $request->filled('date_to') ? Carbon::parse($request->date_to) : Carbon::today(),
        ];
    }
}
