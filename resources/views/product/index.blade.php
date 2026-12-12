@extends('layouts.app')
@section('content')
    <style>
        #mytable th,
        #mytable td {
            padding: 10px;
        }
    </style>
    <!-- Content -->

    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="py-3 breadcrumb-wrapper mb-4"><span class="text-muted fw-light">{{ __('Item List') }} </span></h4>

        <!-- DataTable with Buttons -->
        <div class="card">
            <div class="card-header flex-column flex-md-row">
                <div class="head-label">
                    <h5 class="card-title mb-0">{{ __('Item List') }}</h5>
                </div>
                <div class="dt-action-buttons text-end pt-3 pt-md-0">
                    <div class="dt-buttons">
                        <button type="button" class="dt-button btn btn-secondary" data-bs-toggle="modal" data-bs-target="#uploadProductModal">
                            <span><i class="bx bx-download me-sm-1"></i>
                                <span class="d-none d-sm-inline-block">{{ __('Download Template') }}</span>
                            </span>
                        </button>

                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadProductModal">

                            <span><i class="bx bx-upload me-sm-1"></i>
                                <span class="d-none d-sm-inline-block">{{ __('Import') }}</span>
                            </span>
                        </button>

                        <a class="dt-button create-new btn btn-primary" type="button" href="{{route('product.create')}}" onclick="showLoading()">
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
                            <th>{{ __('Item Code') }}</th>
                            <th>{{ __('Item Name') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Barcode') }}</th>
                            <th>{{ __('Price') }}</th>
                            <th>{{ __('Unit') }}</th>
                            <th>{{ __('Stock Bal.') }}</th>
                            <th>{{ __('Sell Options') }}</th>
                            <th>{{ __('Company') }}</th>
                            <th>{{ __('Branch') }}</th>
                            {{-- <th>Arrange</th> --}}
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($product as $index => $row)
                        <tr>
                            <td data-order="{{ $row->item_code }}" class="fw-semibold">{{ $row->item_code }}</td>
                            <td>{{$row->product_name??""}}</td>
                            <td>{{$row->category->category_name??""}}</td>
                            <td>{{$row->barcode??""}}</td>
                            <td data-order="{{ $row->selling_price }}">{{ money($row->selling_price) }}</td>
                            <td>{{$row->uom_dt->uom_unit??""}}</td>
                            <td @if($row->stock_quantity < 0) style="color:red" @endif>{{ $row->stock_quantity + 0 }}</td>
                            <td>
                                @foreach($row->units as $unit)
                                    <span class="badge bg-label-primary mb-1">{{ $unit->name }} &times;{{ $unit->base_qty + 0 }} · RM {{ number_format($unit->price, 2) }}</span>
                                @endforeach
                            </td>
                            <td>{{$row->company->company_code??""}}</td>
                            <td>{{$row->branch->branch_code??""}}</td>
                            {{-- <td>{{$row->arrangement??""}}</td> --}}
                            <td>@if(isset($row) && $row->is_active == 1)<span style="color:green">{{ __('Active') }}</span>@else<span style="color:red">{{ __('Inactive') }}</span>@endif</td>
                            <td>
                                @if(Auth::user()->role_id == 1)
                                <a style="color:#f0ad00;cursor:pointer" title="{{ __('Adjust Stock') }}"
                                onclick="openAdjustModal('{{ $row->id }}', '{{ addslashes($row->product_name) }}', '{{ $row->stock_quantity }}')">
                                    <i class="fa-solid fa-boxes-stacked"></i>
                                </a>
                                @endif
                                <a href="{{ route('product.viewlog',$row) }}" onclick="showLoading()"><i class="fa-solid fa-eye"></i></a>
                                <a href="{{ route('product.edit',$row) }}" onclick="showLoading()"><i class="fa-solid fa-pen-to-square"></i></a>
                                @if($row->delete_requested_at)
                                    {{-- delete requested: only the superadmin decides --}}
                                    <div class="mt-1">
                                        <span class="badge bg-label-danger" title="{{ $row->delete_reason }}">{{ __('Delete requested') }}</span>
                                        <div class="small text-muted">{{ $row->deleteRequester->name ?? '' }} · {{ \Carbon\Carbon::parse($row->delete_requested_at)->format('d M H:i') }}</div>
                                        @if($row->delete_reason)<div class="small">{{ $row->delete_reason }}</div>@endif
                                        @if(Auth::user()->role_id == 1)
                                            <form method="post" action="{{ route('product.approveDelete', $row) }}" class="d-inline" onsubmit="return confirm(@json(__('Delete this item for good?')))">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-sm btn-danger py-0 px-2">{{ __('Approve delete') }}</button>
                                            </form>
                                            <form method="post" action="{{ route('product.rejectDelete', $row) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">{{ __('Reject') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                @elseif(Auth::user()->role_id == 1)
                                    <a style="color:red;cursor:pointer" title="{{ __('Delete') }}" onclick="if(confirm(@json(__('Are you sure you want to delete?')))){showLoading();window.location.href='{{ route('product.destroy',$row) }}'}"><i class="fa-solid fa-trash"></i></a>
                                @else
                                    <a style="color:red;cursor:pointer" title="{{ __('Request delete') }}" onclick="var r = prompt(@json(__('Ask the superadmin to delete this item. Reason (optional):'))); if (r !== null) { showLoading(); window.location.href='{{ route('product.destroy',$row) }}?reason=' + encodeURIComponent(r); }"><i class="fa-solid fa-trash"></i></a>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <!-- / Content -->

    <div class="modal fade" id="uploadProductModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title"><i class="bx bx-spreadsheet me-1 text-primary"></i> {{ __('Import items from Excel') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <form action="{{ route('product.import') }}" method="POST" enctype="multipart/form-data" onsubmit="showLoading()">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="importCompany" class="form-label">{{ __('Company') }}</label>
                            <select id="importCompany" name="company_id" class="form-select" required>
                                @foreach($companies as $company)
                                    <option value="{{ $company->id }}" @selected(\App\Support\CompanyPick::id() == $company->id)>
                                        {{ $company->company_name ?? '' }} ({{ $company->company_code }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">{{ __('The branch is taken from the company.') }}</small>
                        </div>

                        <div class="border rounded-3 p-3 mb-3">
                            <div class="fw-semibold mb-1"><span class="badge bg-primary rounded-pill me-1">1</span> {{ __('Download the Excel file') }}</div>
                            <p class="small text-muted mb-2">{{ __("Drop-downs list this company's categories and units. Fill one item per row.") }}</p>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="#" class="btn btn-sm btn-outline-secondary js-template" data-with-items="0"><i class="bx bx-download me-1"></i> {{ __('Empty template') }}</a>
                                <a href="#" class="btn btn-sm btn-outline-secondary js-template" data-with-items="1"><i class="bx bx-list-ul me-1"></i> {{ __('Template with current items') }}</a>
                            </div>
                            <p class="small text-muted mt-2 mb-0">{{ __('Use "with current items" to change many prices at once.') }}</p>
                        </div>

                        <div class="border rounded-3 p-3">
                            <div class="fw-semibold mb-1"><span class="badge bg-primary rounded-pill me-1">2</span> {{ __('Upload the filled file') }}</div>
                            <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                            <ul class="small text-muted mt-2 mb-0 ps-3">
                                <li>{{ __('Same barcode (or same name without barcode) updates that item instead of adding it twice.') }}</li>
                                <li>{{ __('Rows with a problem are skipped and listed; the other rows are still saved.') }}</li>
                                <li>{{ __('Stock and cost are not imported here. Add stock through Stock.') }}</li>
                            </ul>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary"><i class="bx bx-upload me-1"></i> {{ __('Upload') }}</button>
                    </div>
                </form>
                <script>
                    // template links follow the chosen company
                    document.querySelectorAll('.js-template').forEach(function (a) {
                        a.addEventListener('click', function (e) {
                            e.preventDefault();
                            var url = new URL(@json(route('product.downloadTemplate')));
                            url.searchParams.set('company_id', document.getElementById('importCompany').value);
                            url.searchParams.set('with_items', a.dataset.withItems);
                            window.location.href = url.toString();
                        });
                    });
                </script>

            </div>
        </div>
    </div>

    <div class="modal fade" id="adjustStockModal" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="post" action="{{ route('stock_adjustment.store') }}" onsubmit="showLoading()">
                @csrf
                <input type="hidden" name="product_id" id="adjust_product_id">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Adjust Stock') }}: <span id="adjustProductName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">{{ __('Current stock') }}: <b id="adjustCurrentStock"></b></p>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Type') }}</label>
                        <select name="type" id="adjust_type" class="form-select" required>
                            <option value="adjust_in">{{ __('Adjust In (add stock)') }}</option>
                            <option value="adjust_out">{{ __('Adjust Out (reduce stock)') }}</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Quantity') }}</label>
                        <input type="number" step="0.01" min="0.01" name="quantity" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Reason') }}</label>
                        <textarea name="reason" class="form-control" rows="3" maxlength="500" required></textarea>
                    </div>
                    <small class="text-muted">{{ __('Applied immediately and saved in the stock log.') }}</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Submit') }}</button>
                </div>
            </form>
        </div>
    </div>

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
            // the search box only looks at Item Code (0), Item Name (1) and Barcode (3)
            columnDefs: [
                { targets: [0, 1, 3], searchable: true },
                { targets: '_all', searchable: false },
            ],
            language: { searchPlaceholder: @json(__('Item code, name or barcode')) },
        });

        window.openAdjustModal = function(id, name, stock){
            $('#adjust_product_id').val(id);
            $('#adjustProductName').text(name);
            $('#adjustCurrentStock').text(stock);
            $('#adjust_type').val('adjust_in').trigger('change');
            $('#adjustStockModal').modal('show');
        };
    });
    </script>
    @endsection
