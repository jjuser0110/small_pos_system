@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <a class="text-muted fw-light" href="{{route('company.index')}}">{{ __('Company') }} /</a> 
         @if (isset($company)) {{ __('Edit') }} @else {{ __('Create') }} @endif
    </h4>
    <div class="row">
        <div class="col-12">
            <div class="card">
            <h5 class="card-header">{{ __('Company Details') }}</h5>
            <div class="card-body">
                <form class="row g-3" enctype="multipart/form-data" @if (isset($company)) method="post" action="{{ route('company.update',$company) }}" @else method="post" action="{{ route('company.store') }}" @endif onsubmit="showLoading()">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="company_name">{{ __('Company Name') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    placeholder="{{ __('Kuching') }}"
                    name="company_name"
                    value="{{$company->company_name??''}}" 
                    required/>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="company_code">{{ __('Company Code') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    placeholder="{{ __('KCH') }}"
                    name="company_code" 
                    value="{{$company->company_code??''}}"
                    required/>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="domain">{{ __('Domain') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    placeholder="shopa.com"
                    name="domain"
                    id="domain"
                    value="{{ old('domain', $company->domain ?? '') }}"/>
                    <small class="text-muted">{{ __('The address this company\'s staff log in at. Staff of this company can only log in on this domain.') }}</small>
                    @error('domain')
                        <small class="text-danger d-block">{{ $message }}</small>
                    @enderror
                </div>
                <div class="col-md-6 mb-4">
                    <label for="select2Basic" class="form-label">{{ __('Branch') }}</label>
                    <select id="select2Basic" name="branch_id" class="select2 form-select" data-allow-clear="true">
                        @foreach($branch as $bran)
                            <option value="{{ $bran->id }}" @if(isset($company) && $company->branch_id == $bran->id) selected @endif>
                                {{ $bran->branch_name ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="logo">{{ __('Logo') }}</label>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="border rounded p-2 d-flex align-items-center justify-content-center bg-white" style="width:160px;height:70px">
                            <img id="logoPreview" src="{{ isset($company) && $company->logoUrl() ? $company->logoUrl() : asset(\App\Models\Company::DEFAULT_LOGO).'?v=2' }}"
                                 data-default="{{ asset(\App\Models\Company::DEFAULT_LOGO) }}?v=2" alt="{{ __('Logo') }}" style="max-width:100%;max-height:100%;object-fit:contain">
                        </div>
                        <small class="text-muted" id="logoNote">
                            @if(isset($company) && $company->logoUrl()) {{ __('Own logo') }} @else {{ __('Default logo') }} @endif
                        </small>
                    </div>
                    <input type="file" class="form-control" name="logo" id="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml,.svg">
                    <small class="text-muted">{{ __('Shown on the login page and menu when this domain is opened. PNG, JPG, WEBP or SVG, up to 2 MB. Leave empty to keep the current logo.') }}</small>
                    @error('logo')
                        <small class="text-danger d-block">{{ $message }}</small>
                    @enderror
                    @if(isset($company) && $company->logo)
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo">
                            <label class="form-check-label" for="remove_logo">{{ __('Use the default logo') }}</label>
                        </div>
                    @endif
                </div>
                <hr>
                <div class="col-12">
                    <button type="submit" name="submitButton" class="btn btn-primary">{{ __('Submit') }}</button>
                    <a href="{{ route('company.index') }}" class="btn btn-outline-secondary ms-2 js-back-btn" onclick="showLoading()"><i class="bx bx-arrow-back"></i> {{ __('Back') }}</a>
                </div>
                </form>
            </div>
            </div>
        </div>
    </div>
</div>
<!-- / Content -->
@endsection

@section('scripts')
<script>
    // preview the chosen logo before saving
    (function () {
        var input = document.getElementById('logo'), img = document.getElementById('logoPreview'),
            note = document.getElementById('logoNote'), remove = document.getElementById('remove_logo'),
            saved = img.getAttribute('src');
        input.addEventListener('change', function () {
            if (input.files && input.files[0]) {
                img.src = URL.createObjectURL(input.files[0]);
                note.textContent = @json(__('New logo (not saved yet)'));
                if (remove) remove.checked = false;
            }
        });
        if (remove) remove.addEventListener('change', function () {
            if (remove.checked) { input.value = ''; img.src = img.dataset.default; note.textContent = @json(__('Default logo')); }
            else { img.src = saved; note.textContent = @json(__('Own logo')); }
        });
    })();
</script>
@endsection
