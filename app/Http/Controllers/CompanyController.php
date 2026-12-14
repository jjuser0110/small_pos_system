<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Spatie\Browsershot\Browsershot;
use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\Branch;
use Bouncer;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $login_user = Auth::user();
        if($login_user->role_id == 3){
            $company = $this->applyCompanyPick(Company::where('branch_id',$login_user->branch_id), 'id')->get();
        }else{
            $company = $this->applyCompanyPick(Company::query(), 'id')->get();
        }

        return view('company.index')->with('company',$company);
    }

    public function create()
    {
        $login_user = Auth::user();
        if($login_user->role_id == 3){
            $branch = Branch::where('id',$login_user->branch_id)->get();
        }else{
            $branch = Branch::all();
        }

        return view('company.create')->with('branch',$branch);
    }

    public function store(Request $request)
    {
        $request->merge(['domain' => Company::normalizeDomain($request->domain)]);
        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'domain'    => $this->domainRules(),
            'logo'      => $this->logoRules(),
        ]);
        $this->authorizeBranchId($request->branch_id);

        $company = Company::create($request->only(['branch_id', 'company_name', 'company_code', 'domain']));
        $this->saveLogo($request, $company);

        return redirect()->route('company.index')->withSuccess('Data saved');
    }

    public function edit(Company $company)
    {
        $this->authorizeCompany($company);

        $login_user = Auth::user();
        if($login_user->role_id == 3){
            $branch = Branch::where('id',$login_user->branch_id)->get();
        }else{
            $branch = Branch::all();
        }

        return view('company.create')->with('company',$company)->with('branch',$branch);
    }

    public function update(Request $request, Company $company)
    {
        $this->authorizeCompany($company);
        $request->merge(['domain' => Company::normalizeDomain($request->domain)]);
        $request->validate([
            'branch_id' => 'sometimes|required|exists:branches,id',
            'domain'    => $this->domainRules($company),
            'logo'      => $this->logoRules(),
        ]);
        if ($request->has('branch_id')) {
            $this->authorizeBranchId($request->branch_id);
        }

        $company->update($request->only(['branch_id', 'company_name', 'company_code', 'domain']));
        $this->saveLogo($request, $company);
        return redirect()->route('company.index')->withSuccess('Data updated');
    }

    public function destroy(Company $company)
    {
        $this->authorizeCompany($company);

        if($company->categories()->count()>0 || $company->users()->count()>0){
            return redirect()->route('company.index')->withErrors('Company has related items. You can not delete this.');
        }
        $company->delete();

        return redirect()->route('company.index')->withSuccess('Data deleted');
    }

    /** Branch managers may only manage companies in their own branch. */
    private function authorizeCompany(Company $company): void
    {
        if (!$this->userCanAccess($company->branch_id, $company->id)) {
            abort(403, 'Access denied');
        }
    }

    private function authorizeBranchId($branchId): void
    {
        if (!$this->userCanAccess($branchId, null)) {
            abort(403, 'Access denied');
        }
    }

    private function logoRules(): array
    {
        // PNG / JPG / WEBP / SVG up to 2 MB. An SVG can carry scripts, so one with any script,
        // event handler, javascript: link, embedded HTML or outside file in it is refused.
        // some SVGs are read as plain text/XML by the server, so an .svg is checked by its content below instead
        $type = $this->isSvg(request()->file('logo')) ? 'extensions:svg' : 'mimes:png,jpg,jpeg,webp';
        return ['nullable', 'file', $type, 'max:2048',
            function ($attribute, $file, $fail) {
                if (!$this->isSvg($file)) {
                    return;
                }
                $svg = (string) file_get_contents($file->getRealPath());
                if (!preg_match('/<svg[\s>]/i', $svg)) {
                    $fail(__('This SVG file could not be read.'));
                    return;
                }
                $unsafe = [
                    '/<\s*script/i', '/<\s*foreignObject/i', '/<\s*iframe/i', '/<\s*embed/i', '/<\s*object/i',
                    '/\son[a-z]+\s*=/i',                          // onload=, onclick= ...
                    '/javascript\s*:/i', '/vbscript\s*:/i', '/data\s*:\s*text\/html/i',
                    '/<!ENTITY/i',                                  // XML entity tricks
                    '/(xlink:)?href\s*=\s*["\']\s*(https?:)?\/\//i',  // pulls in an outside file
                    '/@import/i',
                ];
                foreach ($unsafe as $pattern) {
                    if (preg_match($pattern, $svg)) {
                        $fail(__('This SVG has scripts or links in it and cannot be used. Please save it again as a plain SVG, or use PNG.'));
                        return;
                    }
                }
            },
        ];
    }

    private function isSvg($file): bool
    {
        return $file && (strtolower($file->getClientOriginalExtension()) === 'svg'
            || in_array($file->getMimeType(), ['image/svg+xml', 'image/svg'], true));
    }

    /** New upload replaces the old logo; "use default logo" removes it. */
    private function saveLogo(Request $request, Company $company): void
    {
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $ext  = $this->isSvg($file) ? 'svg' : strtolower($file->extension());
            $name = 'company-' . $company->id . '-' . time() . '.' . $ext;
            $file->move(public_path(Company::LOGO_DIR), $name);
            $this->deleteLogoFile($company->logo);
            $company->update(['logo' => Company::LOGO_DIR . '/' . $name]);
        } elseif ($request->boolean('remove_logo') && $company->logo) {
            $this->deleteLogoFile($company->logo);
            $company->update(['logo' => null]);
        }
    }

    private function deleteLogoFile(?string $path): void
    {
        if ($path && str_starts_with($path, Company::LOGO_DIR . '/') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }

    private function domainRules(?Company $ignore = null): array
    {
        return [
            'nullable', 'string', 'max:191',
            // host names only (underscores allowed for local hosts like small_pos_system.test)
            'regex:/^[a-z0-9]([a-z0-9_-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9_-]*[a-z0-9])?)+$/',
            \Illuminate\Validation\Rule::unique('companies', 'domain')->ignore($ignore?->id)->whereNull('deleted_at'),
        ];
    }
}
