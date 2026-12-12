@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <a class="text-muted fw-light" href="{{route('branch_manager.index')}}">{{ __('Branch Manager') }} /</a> 
         @if (isset($branch_manager)) {{ __('Edit') }} @else {{ __('Create') }} @endif
    </h4>
    <div class="row">
        <div class="col-12">
            <div class="card">
            <h5 class="card-header">{{ __('Branch Manager Details') }}</h5>
            <div class="card-body">
                <form class="row g-3" enctype="multipart/form-data" @if (isset($branch_manager)) method="post" action="{{ route('branch_manager.update',$branch_manager) }}" @else method="post" action="{{ route('branch_manager.store') }}" @endif onsubmit="showLoading()">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="name">{{ __('Branch Manager Name') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    placeholder="{{ __('Jack') }}"
                    name="name"
                    value="{{$branch_manager->name??''}}" 
                    required/>
                </div>
                <div class="col-md-6 mb-4">
                    <label for="select2Basic" class="form-label">{{ __('Branch') }}</label>
                    <select id="select2Basic" name="branch_id" class="select2 form-select" data-allow-clear="true">
                        @foreach($branch as $bran)
                            <option value="{{ $bran->id }}" @if(isset($branch_manager) && $branch_manager->branch_id == $bran->id) selected @endif>
                                {{ $bran->branch_name ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="username">{{ __('Username') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    placeholder="{{ __('Jack1994') }}"
                    name="username" 
                    value="{{$branch_manager->username??''}}"
                    @if(isset($branch_manager)) readonly @endif
                    required/>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">{{ __('Password') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    name="password" 
                    @if(!isset($branch_manager)) required @endif/>
                </div>
                @if(isset($branch_manager))
                <div class="col-md-7">
                    <label class="form-label" for="password">{{ __('Is Active?') }}</label>
                    <select name="is_active" class="form-control">
                        <option value="1" <?php echo isset($branch_manager)&&$branch_manager->is_active == 1?'selected':'' ?>>{{ __('Active') }}</option>
                        <option value="0" <?php echo isset($branch_manager)&&$branch_manager->is_active == 0?'selected':'' ?>>{{ __('Inactive') }}</option>
                    </select>
                </div>
                @endif
                <div class="col-md-7">
                    <label class="form-label" for="can_approve_advance">{{ __('Can approve advances?') }}</label>
                    <select name="can_approve_advance" id="can_approve_advance" class="form-control">
                        <option value="0" @selected(!old('can_approve_advance', $branch_manager->can_approve_advance ?? false))>{{ __('No') }}</option>
                        <option value="1" @selected(old('can_approve_advance', $branch_manager->can_approve_advance ?? false))>{{ __('Yes') }}</option>
                    </select>
                    <small class="text-muted">{{ __('Yes: this manager can approve or reject staff advances for their own branch. No: only the superadmin can.') }}</small>
                </div>
                <hr>
                <div class="col-12">
                    <button type="submit" name="submitButton" class="btn btn-primary">{{ __('Submit') }}</button>
                    <a href="{{ route('branch_manager.index') }}" class="btn btn-outline-secondary ms-2 js-back-btn" onclick="showLoading()"><i class="bx bx-arrow-back"></i> {{ __('Back') }}</a>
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
