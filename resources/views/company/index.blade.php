@extends('layouts.app')
@section('content')
    <!-- Content -->

    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="py-3 breadcrumb-wrapper mb-4"><span class="text-muted fw-light">{{ __('Company') }} </span></h4>

        <!-- DataTable with Buttons -->
        <div class="card">
            <div class="card-header flex-column flex-md-row">
                <div class="head-label">
                    <h5 class="card-title mb-0">{{ __('Company Listing') }}</h5>
                </div>
                <div class="dt-action-buttons text-end pt-3 pt-md-0">
                    <div class="dt-buttons"> 
                        <a class="dt-button create-new btn btn-primary" type="button" href="{{route('company.create')}}" onclick="showLoading()">
                            <span><i class="bx bx-plus me-sm-1"></i> 
                                <span class="d-none d-sm-inline-block">{{ __('Add New Record') }}</span>
                            </span>
                        </a> 
                    </div>
                </div>
            </div>
            <div class="card-datatable text-nowrap">
                <table class="dt-column-search table table-bordered" id="mytable">
                    <thead>
                        <tr>
                            <th>{{ __('No') }}</th>
                            <th>{{ __('Branch') }}</th>
                            <th>{{ __('Company Name') }}</th>
                            <th>{{ __('Company Code') }}</th>
                            <th>{{ __('Domain') }}</th>
                            <th>{{ __('Logo') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($company as $index => $row)
                        <tr>
                            <td>{{$index+1??""}}</td>
                            <td>{{$row->branch->branch_code??""}}</td>
                            <td>{{$row->company_name??""}}</td>
                            <td>{{$row->company_code??""}}</td>
                            <td>{{$row->domain??""}}</td>
                            <td>
                                @if($row->logoUrl())
                                    <span class="d-inline-flex align-items-center justify-content-center bg-white rounded p-1" style="width:90px;height:36px"><img src="{{ $row->logoUrl() }}" alt="" style="max-width:100%;max-height:100%;object-fit:contain"></span>
                                @else
                                    <small class="text-muted">{{ __('Default logo') }}</small>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('company.edit',$row) }}" onclick="showLoading()"><i class="fa-solid fa-pen-to-square"></i></a>
                                <a style="color:red;cursor:pointer" onclick="if(confirm('Are you sure you want to delete?')){showLoading();window.location.href='{{ route('company.destroy',$row) }}'}"><i class="fa-solid fa-trash"></i></a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <!-- / Content -->


    @endsection
    @section('page-js')
    @endsection
    @section('scripts')
      <script>
    $(function(){
      var table = $('#mytable').DataTable({
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
        pageLength: 10,
        displayLength: 5,
        lengthMenu: [5, 10, 25, 50, 75, 100],
      });
    });
  </script>
    @endsection