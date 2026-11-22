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
                <hr>
                <div class="col-12">
                    <button type="submit" name="submitButton" class="btn btn-primary">{{ __('Submit') }}</button>
                    <a href=\"{{ route('company.index') }}" class="btn btn-outline-secondary ms-2 js-back-btn" onclick="showLoading()"><i class="bx bx-arrow-back"></i> {{ __('Back') }}</a>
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
@endsection
