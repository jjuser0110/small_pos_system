<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Spatie\Browsershot\Browsershot;
use Illuminate\Http\Request;
use App\Models\Branch;
use Bouncer;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class BranchController extends Controller
{
    public function index(Request $request)
    {
        $branch = Branch::all();

        return view('branch.index')->with('branch',$branch);
    }

    public function create()
    {
        return view('branch.create');
    }

    public function store(Request $request)
    {
        $branch = Branch::create($this->fields($request));

        return redirect()->route('branch.index')->withSuccess('Data saved');
    }

    public function edit(Branch $branch)
    {
        return view('branch.create')->with('branch',$branch);
    }

    public function update(Request $request, Branch $branch)
    {
        $branch->update($this->fields($request));
        return redirect()->route('branch.index')->withSuccess('Data updated');
    }

    private function fields(Request $request): array
    {
        $request->validate([
            'branch_name' => 'required|string|max:255',
            'branch_code' => 'required|string|max:50',
        ]);
        return $request->only(['branch_name', 'branch_code'])
            + [
                'managers_can_add_staff'       => $request->boolean('managers_can_add_staff'),
                'managers_can_approve_advance' => $request->boolean('managers_can_approve_advance'),
                'managers_can_view_company_report' => $request->boolean('managers_can_view_company_report'),
                'managers_can_approve_expense' => $request->boolean('managers_can_approve_expense'),
                'managers_can_approve_refund'  => $request->boolean('managers_can_approve_refund'),
                'managers_can_approve_damage'  => $request->boolean('managers_can_approve_damage'),
            ];
    }

    public function destroy(Branch $branch)
    {
        if($branch->companies()->count()>0){
            return redirect()->route('branch.index')->withErrors('Branch has related items. You can not delete this.');
        }
        $branch->delete();

        return redirect()->route('branch.index')->withSuccess('Data deleted');
    }

}
