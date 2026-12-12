@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <a class="text-muted fw-light" href="{{route('company_staff.index')}}">{{ __('Staff') }} /</a>
         @if (isset($company_staff)) {{ __('Edit') }} @else {{ __('Create') }} @endif
    </h4>
    <div class="row">
        <div class="col-12">
            <div class="card">
            <h5 class="card-header">{{ __('Staff Details') }}</h5>
            <div class="card-body">
                <form class="row g-3" enctype="multipart/form-data" @if (isset($company_staff)) method="post" action="{{ route('company_staff.update',$company_staff) }}" @else method="post" action="{{ route('company_staff.store') }}" @endif onsubmit="showLoading()">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="name">{{ __('Staff Name') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    placeholder="{{ __('Jack') }}"
                    name="name"
                    value="{{$company_staff->name??''}}"
                    required/>
                </div>
                <div class="col-md-6 mb-4">
                    <label for="select2Basic" class="form-label">{{ __('Company') }}</label>
                    <select id="select2Basic" name="company_id" class="select2 form-select" data-allow-clear="true">
                        @foreach($company as $com)
                            <option value="{{ $com->id }}" @if(isset($company_staff) ? $company_staff->company_id == $com->id : \App\Support\CompanyPick::id() == $com->id) selected @endif>
                                {{ $com->company_name ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="shift">{{ __('Shift') }}</label>
                    <select name="shift" id="shift" class="form-select" required>
                        <option value="" disabled {{ old('shift', $company_staff->shift ?? '') == '' ? 'selected' : '' }}>{{ __('Select shift') }}</option>
                        @foreach(config('fsmart.shifts') as $code => $time)
                            <option value="{{ $code }}" {{ old('shift', $company_staff->shift ?? '') == $code ? 'selected' : '' }}>
                                {{ $code }} ({{ $time['start'] }} – {{ $time['end'] }})
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Login opens {{ config('fsmart.grace_minutes') }} min before the shift and closes {{ config('fsmart.grace_minutes') }} min after it ends.</small>
                    @error('shift')
                        <small class="text-danger d-block">{{ $message }}</small>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="shift_salary">{{ __('Shift Salary (RM)') }}</label>
                    <input type="number" id="shift_salary" name="shift_salary" class="form-control" min="0" step="0.01" inputmode="decimal"
                           value="{{ old('shift_salary', isset($company_staff) && $company_staff->shift_salary !== null ? $company_staff->shift_salary + 0 : '') }}"
                           placeholder="{{ __('e.g. 60') }}">
                    <small class="text-muted">{{ __('Pay for one shift. The staff page counts it for each day present.') }}</small>
                    @error('shift_salary')
                        <small class="text-danger d-block">{{ $message }}</small>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="username">{{ __('Username') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    placeholder="{{ __('Jack1994') }}"
                    name="username"
                    value="{{$company_staff->username??''}}"
                    @if(isset($company_staff)) readonly @endif
                    required/>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">{{ __('Password') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    name="password"
                    @if(!isset($company_staff)) required @endif/>
                </div>
                @if(isset($company_staff))
                <div class="col-md-7">
                    <label class="form-label" for="password">{{ __('Is Active?') }}</label>
                    <select name="is_active" class="form-control">
                        <option value="1" <?php echo isset($company_staff)&&$company_staff->is_active == 1?'selected':'' ?>>{{ __('Active') }}</option>
                        <option value="0" <?php echo isset($company_staff)&&$company_staff->is_active == 0?'selected':'' ?>>{{ __('Inactive') }}</option>
                    </select>
                </div>
                @endif
                <hr>
                <div class="col-12">
                    <button type="submit" name="submitButton" class="btn btn-primary">{{ __('Submit') }}</button>
                    <a href="{{ route('company_staff.index') }}" class="btn btn-outline-secondary ms-2 js-back-btn" onclick="showLoading()"><i class="bx bx-arrow-back"></i> {{ __('Back') }}</a>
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
