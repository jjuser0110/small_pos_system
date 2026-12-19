@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <a class="text-muted fw-light" href="{{route('branch.index')}}">{{ __('Branch') }} /</a> 
         @if (isset($branch)) {{ __('Edit') }} @else {{ __('Create') }} @endif
    </h4>
    <div class="row">
        <div class="col-12">
            <div class="card">
            <h5 class="card-header">{{ __('Branch Details') }}</h5>
            <div class="card-body">
                <form class="row g-3" enctype="multipart/form-data" @if (isset($branch)) method="post" action="{{ route('branch.update',$branch) }}" @else method="post" action="{{ route('branch.store') }}" @endif onsubmit="showLoading()">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="branch_name">{{ __('Branch Name') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    placeholder="{{ __('Kuching') }}"
                    name="branch_name"
                    value="{{$branch->branch_name??''}}" 
                    required/>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="branch_code">{{ __('Branch Code') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    placeholder="{{ __('KCH') }}"
                    name="branch_code" 
                    value="{{$branch->branch_code??''}}"
                    required/>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="managers_can_add_staff" name="managers_can_add_staff" value="1"
                               @checked(old('managers_can_add_staff', $branch->managers_can_add_staff ?? false))>
                        <label class="form-check-label fw-semibold" for="managers_can_add_staff">{{ __('Branch managers can open staff accounts') }}</label>
                    </div>
                    <small class="text-muted">{{ __('When ticked, this branch\'s managers can add and edit staff for their own branch. Only the superadmin can delete staff.') }}</small>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="managers_can_approve_advance" name="managers_can_approve_advance" value="1"
                               @checked(old('managers_can_approve_advance', $branch->managers_can_approve_advance ?? false))>
                        <label class="form-check-label fw-semibold" for="managers_can_approve_advance">{{ __('Branch managers can approve advances') }}</label>
                    </div>
                    <small class="text-muted">{{ __('When ticked, this branch\'s managers can approve or reject staff advances for their own branch. When not ticked, only the superadmin can.') }}</small>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="managers_can_approve_expense" name="managers_can_approve_expense" value="1"
                               @checked(old('managers_can_approve_expense', $branch->managers_can_approve_expense ?? false))>
                        <label class="form-check-label fw-semibold" for="managers_can_approve_expense">{{ __('Branch managers can approve expenses') }}</label>
                    </div>
                    <small class="text-muted">{{ __('When ticked, this branch\'s managers can approve or reject counter expenses for their own branch. When not ticked, only the superadmin can.') }}</small>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="managers_can_approve_refund" name="managers_can_approve_refund" value="1"
                               @checked(old('managers_can_approve_refund', $branch->managers_can_approve_refund ?? false))>
                        <label class="form-check-label fw-semibold" for="managers_can_approve_refund">{{ __('Branch managers can approve refunds') }}</label>
                    </div>
                    <small class="text-muted">{{ __('When ticked, this branch\'s managers can approve or reject refunds for their own branch. When not ticked, only the superadmin can.') }}</small>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="managers_can_approve_damage" name="managers_can_approve_damage" value="1"
                               @checked(old('managers_can_approve_damage', $branch->managers_can_approve_damage ?? false))>
                        <label class="form-check-label fw-semibold" for="managers_can_approve_damage">{{ __('Branch managers can approve damage') }}</label>
                    </div>
                    <small class="text-muted">{{ __('When ticked, this branch\'s managers can approve or reject damage reports for their own branch (stock is removed on approval). When not ticked, only the superadmin can.') }}</small>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="managers_can_view_company_report" name="managers_can_view_company_report" value="1"
                               @checked(old('managers_can_view_company_report', $branch->managers_can_view_company_report ?? false))>
                        <label class="form-check-label fw-semibold" for="managers_can_view_company_report">{{ __('Branch managers can view Company Report') }}</label>
                    </div>
                    <small class="text-muted">{{ __('When ticked, this branch\'s managers can open the Company Report, for their own branch\'s companies only.') }}</small>
                </div>
                <hr>
                <div class="col-12">
                    <button type="submit" name="submitButton" class="btn btn-primary">{{ __('Submit') }}</button>
                    <a href="{{ route('branch.index') }}" class="btn btn-outline-secondary ms-2 js-back-btn" onclick="showLoading()"><i class="bx bx-arrow-back"></i> {{ __('Back') }}</a>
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
