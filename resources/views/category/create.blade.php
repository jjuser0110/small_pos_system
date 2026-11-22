@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <a class="text-muted fw-light" href="{{route('category.index')}}">{{ __('Category') }} /</a>
         @if (isset($category)) {{ __('Edit') }} @else {{ __('Create') }} @endif
    </h4>
    <div class="row">
        <div class="col-12">
            <div class="card">
            <h5 class="card-header">{{ __('Category Details') }}</h5>
            <div class="card-body">
                <form class="row g-3" enctype="multipart/form-data" @if (isset($category)) method="post" action="{{ route('category.update',$category) }}" @else method="post" action="{{ route('category.store') }}" @endif onsubmit="showLoading()">
                @csrf
                <div class="col-md-7 mb-4">
                    <label for="select2Basic" class="form-label">{{ __('Company') }}</label>
                    <select id="select2Basic" name="company_id" class="select2 form-select" data-allow-clear="true">
                        @foreach($company as $com)
                            <option value="{{ $com->id }}" @if(isset($category) ? $category->company_id == $com->id : \App\Support\CompanyPick::id() == $com->id) selected @endif>
                                {{ $com->company_name ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="category_name">{{ __('Category Name') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    placeholder="{{ __('Snack') }}"
                    name="category_name"
                    value="{{$category->category_name??''}}"
                    required/>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="arrangement">{{ __('Arrangement') }}</label>
                    <input
                    type="text"
                    class="form-control"
                    placeholder="1"
                    name="arrangement"
                    value="{{$category->arrangement??''}}"/>
                </div>
                <div class="col-12">
                    <small class="text-muted">{{ __('Arrangement sets the order of categories on the counter (1 first). Categories without a number come last.') }}</small>
                </div>
                <hr>
                <div class="col-12">
                    <button type="submit" name="submitButton" class="btn btn-primary">{{ __('Submit') }}</button>
                    <a href=\"{{ route('category.index') }}" class="btn btn-outline-secondary ms-2 js-back-btn" onclick="showLoading()"><i class="bx bx-arrow-back"></i> {{ __('Back') }}</a>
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
