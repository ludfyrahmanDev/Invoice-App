@extends('layouts.app')

@section('content-app')
    <div class="container-fluid mt-4">
        <div class="card">
            <div class="card-header d-none">
                <h4 class="card-title mb-1">{{ $title }}</h4>
                @if (session('failed'))
                    <div class="alert alert-danger mg-b-0" role="alert">
                        <button aria-label="Close" class="close" data-bs-dismiss="alert" type="button">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        {{ session('failed') }}
                    </div>
                @endif
            </div>
            <div class="card-body">
                <div class="card-body pt-0">
                    @if (session('failed'))
                        <div class="alert alert-danger" role="alert">
                            <button aria-label="Close" class="close" data-bs-dismiss="alert" type="button">
                                <span aria-hidden="true">&times;</span>
                            </button>
                            {{ session('failed') }}
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form class="form-horizontal"
                        id="formid"
                        action="{{ $data->type == 'create' ? route('purchase.store') : route('purchase.update', $data->id) }}"
                        method="POST" enctype="multipart/form-data" data-parsley-validate="">
                        @csrf
                        @if ($data->type != 'create')
                            @method('PUT')
                        @endif
                        <div class="row">
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label for="" class="d-none">Invoice Number <span class="tx-danger">*</span></label>
                                            <div class="row no-gutters">
                                                <div class="col">
                                                    <input type="text" min="1" id="invoice_number" name="invoice_number"
                                                    class="form-control @error('invoice_number') parsley-error @enderror" placeholder="Invoice Number"
                                                    value="{{ $data->invoice_number == '' ? old('invoice_number') : $data->invoice_number }}" readonly>
                                                </div>
                                                <div class="col">
                                                    <input type="text" min="1" id="invoice_code" name="invoice_code"
                                                class="form-control @error('invoice_code') parsley-error @enderror" placeholder="No Urut Bako"
                                                value="{{ $data->invoice_code == '' ? old('invoice_code') : $data->invoice_code }}">
                                                </div>
                                            </div>
                                            @error('invoice_number')
                                                <ul class="parsley-errors-list filled" id="parsley-id-5">
                                                    <li class="parsley-required">{{ $message }}</li>
                                                </ul>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label for="" class="d-none">Tanggal Transaksi <span class="tx-danger">*</span></label>
                                            <div class="input-group">
                                                <div class="input-group-text">
                                                    <div class="input-group-text">
                                                        <i class="typcn typcn-calendar-outline tx-24 lh--9 op-6"></i>
                                                    </div>
                                                </div>
                                                <input type="text" class="form-control fc-datepicker" placeholder="Tanggal Transaksi" value="{{ $data->invoice_date == '' ? old('invoice_date') : $data->invoice_date }}" name="invoice_date">
                                            </div>
                                            @error('invoice_date')
                                                <ul class="parsley-errors-list filled" id="parsley-id-5">
                                                    <li class="parsley-required">{{ $message }}</li>
                                                </ul>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label for="" class="d-none">Belandang <span class="tx-danger">*</span></label>
                                            <select name="supplier_id" class="form-control select2 @error('supplier_id') parsley-error @enderror" id="supplier_id">
                                                <option value="">Pilih Belandang</option>
                                                @foreach ($suppliers as $item)
                                                    <option {{$item->id == $data->supplier_id ? 'selected' : ''}} tax="{{$item->pajak}}" value="{{ $item->id }}">{{ $item->name_alias }} </option>
                                                @endforeach
                                            </select>
                                            @error('supplier_id')
                                                <ul class="parsley-errors-list filled" id="parsley-id-5">
                                                    <li class="parsley-required">{{ $message }}</li>
                                                </ul>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label for="" class="d-none">Keterangan </label>
                                                <input type="text" name="description" value="{{ $data->description == '' ? old('description') : $data->description }}" class="form-control @error('description') parsley-error @enderror" placeholder="Keterangan">
                                            @error('description')
                                                <ul class="parsley-errors-list filled" id="parsley-id-5">
                                                    <li class="parsley-required">{{ $message }}</li>
                                                </ul>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="" class="d-none">Berat Awal <span class="tx-danger">*</span></label>

                                            <div class="input-group">
                                                <input type="number" min="1" id="initial_weight" name="initial_weight"
                                                class="form-control @error('initial_weight') parsley-error @enderror" placeholder="Berat Awal"
                                                value="{{ $data->initial_weight == '' ? old('initial_weight') : $data->initial_weight }}">
                                                <div class="input-group-text">
                                                    <div class="input-group-text">
                                                        Kg
                                                    </div>
                                                </div><!-- input-group-text -->
                                            </div>
                                            @error('initial_weight')
                                                <ul class="parsley-errors-list filled" id="parsley-id-5">
                                                    <li class="parsley-required">{{ $message }}</li>
                                                </ul>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="" class="d-none">Berat Afkir <span class="tx-danger">*</span></label>

                                            <div class="input-group">
                                                <div class="input-group-text">
                                                    <div class="input-group-text">
                                                        <b id="reject_weight_presentase">0%</b>
                                                    </div>
                                                </div><!-- input-group-text -->
                                                <input type="number" min="0" id="reject_weight" name="reject_weight"
                                                class="form-control @error('reject_weight') parsley-error @enderror" placeholder="Berat Afkir"
                                                value="{{ $data->reject_weight == '' ? old('reject_weight') : $data->reject_weight }}">
                                                <div class="input-group-text">
                                                    <div class="input-group-text">
                                                        Kg
                                                    </div>
                                                </div><!-- input-group-text -->
                                            </div>
                                            @error('reject_weight')
                                                <ul class="parsley-errors-list filled" id="parsley-id-5">
                                                    <li class="parsley-required">{{ $message }}</li>
                                                </ul>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="" class="d-none">Berat Masuk <span class="tx-danger">*</span></label>

                                            <div class="input-group">
                                                <input type="number" min="1" id="final_weight" name="final_weight"
                                                class="form-control @error('final_weight') parsley-error @enderror" placeholder="Berat Masuk"
                                                value="{{ $data->final_weight == '' ? old('final_weight') : $data->final_weight }}">
                                                <div class="input-group-text">
                                                    <div class="input-group-text">
                                                        Kg
                                                    </div>
                                                </div><!-- input-group-text -->
                                            </div>
                                            @error('final_weight')
                                                <ul class="parsley-errors-list filled" id="parsley-id-5">
                                                    <li class="parsley-required">{{ $message }}</li>
                                                </ul>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <div id="item-list-error" class="alert alert-danger d-none" role="alert"></div>
                                        <table class="table product-item">
                                           <thead>
                                            <tr>
                                                <th>Jenis Barang</th>
                                                <th>Qty</th>
                                                <th>Harga</th>
                                                <th>Total</th>
                                                <th>Aksi</th>
                                            </tr>
                                           </thead>
                                            <tbody>
                                                @if($data->type != 'create' && !old('qty'))
                                                    @foreach ($data->purchase_detail as $item)
                                                        <tr>
                                                            <td>{{$item->subcategory->name}} <input type="hidden" name="subcategory_id[]" value="{{$item->subcategory_id}}" /></td>
                                                            <td class="editable">
                                                                <input type="number" min="1" class="form-control qty-input" name="qty[]" value="{{$item->qty}}" />
                                                                <small class="text-danger qty-error d-none">Qty tidak boleh 0 atau kosong</small>
                                                            </td>
                                                            <td>{{Helper::price($item->price)}} <input type="hidden" name="price[]" value="{{$item->price}}" class="price-input" /></td>
                                                            <td><span class="subtotal">{{Helper::price($item->subtotal)}}</span> <input type="hidden" name="subtotal[]" value="{{$item->subtotal}}" class="subtotal-input" /></td>
                                                            <td><button type="button" class="btn btn-danger btn-sm remove-item">Hapus</button></td>
                                                        </tr>
                                                    @endforeach
                                                @elseif(old('qty'))
                                                    @foreach (old('qty') as $index => $qty)
                                                        <tr>
                                                            <td><span id='categoryName' category-id="{{ old('subcategory_id.'.$index) }}"></span> <input type="hidden" name="subcategory_id[]" value="{{ old('subcategory_id.'.$index) }}" /></td>
                                                            <td class="editable">
                                                                <input type="number" min="1" class="form-control qty-input @error('qty.'.$index) parsley-error is-invalid @enderror" name="qty[]" value="{{ $qty }}" />
                                                                @error('qty.'.$index)
                                                                    <small class="text-danger qty-error d-block">{{ $message }}</small>
                                                                @else
                                                                    <small class="text-danger qty-error d-none">Qty tidak boleh 0 atau kosong</small>
                                                                @enderror
                                                            </td>
                                                            <td>{{ Helper::price(old('price.'.$index)) }} <input type="hidden" name="price[]" value="{{ old('price.'.$index) }}" class="price-input" /></td>
                                                            <td><span class="subtotal">{{ Helper::price(old('subtotal.'.$index)) }}</span> <input type="hidden" name="subtotal[]" value="{{ old('subtotal.'.$index) }}" class="subtotal-input" /></td>
                                                            <td><button type="button" class="btn btn-danger btn-sm remove-item">Hapus</button></td>
                                                        </tr>
                                                    @endforeach
                                                @else
                                                <tr id="empty">
                                                    <td class="text-center" colspan="5">Data Kosong</td>
                                                </tr>
                                                @endif

                                            </tbody>
                                        </table>
                                    </div>


                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="">Pajak </label>
                                            <input type="number" min="0" readonly id="tax" name="tax"
                                                class="form-control @error('tax') parsley-error @enderror" placeholder="Pajak"
                                                value="{{ $data->tax == '' ? old('tax') : $data->tax }}">
                                            @error('tax')
                                                <ul class="parsley-errors-list filled" id="parsley-id-5">
                                                    <li class="parsley-required">{{ $message }}</li>
                                                </ul>
                                            @enderror
                                        </div>
                                    </div>


                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="panel panel-primary tabs-style-2">
                                    <div class=" tab-menu-heading">
                                        <div class="tabs-menu1">
                                            <!-- Tabs -->
                                            <ul class="nav panel-tabs main-nav-line">
                                                @foreach ($parent as $index => $item)
                                                <li><a href="#tab{{$index}}" class="nav-link {{$index == 0 ? 'active' : ''}}" data-bs-toggle="tab">{{$item->name}}</a></li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="panel-body tabs-menu-body main-content-body-right border">
                                        <div class="tab-content">
                                            @foreach ($parent as $index => $item)
                                                <div class="tab-pane {{$index == 0 ? 'active' : ''}}" id="tab{{$index}}">
                                                    @foreach ($item->subcategory as $childItem)
                                                        <button id="childItem" type="button" parent="{{$item->id}}" category-name="{{$childItem->name}}({{$item->name}})" price="{{$childItem->purchase_price}}" category-id="{{$childItem->id}}" class="btn mb-2 {{$childItem->purchase_price == 0 ? 'btn-secondary' : 'btn-primary'}}">{{$childItem->name}}</button>
                                                    @endforeach
                                                </div>
                                                @endforeach
                                        </div>
                                    </div>
                                </div>

                            </div>
                            @if($data->phase == 'draft' || $data->type == 'create')
                            <div class="col-md-8">
                                <label for="">Status</label>
                                <div class="form-group">
                                    <select name="phase" class="form-control select2 @error('phase') parsley-error @enderror" id="phase">
                                        <option value="draft" {{$data->phase == 'draft' ? 'selected' : ''}}>Draft</option>
                                        <option value="publish" {{$data->phase == 'publish' ? 'selected' : ''}}>Publish</option>
                                    </select>
                                    @error('phase')
                                        <ul class="parsley-errors-list filled" id="parsley-id-5">
                                            <li class="parsley-required">{{ $message }}</li>
                                        </ul>
                                    @enderror
                                </div>
                            </div>
                            @endif
                        </div>
                        <div class="form-group mb-0 mt-3 justify-content-end">
                            <div>
                                <button type="submit" class="btn btn-primary">Simpan</button>
                                <button type="reset" class="btn btn-secondary">Batal</button>
                                <a href="{{ route('purchase.index') }}" class="btn btn-info">Lihat Transaksi</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@push('script')
    <script>
        $(document).ready(function() {
            $('[id^=categoryName]').each(function() {
                var categoryId = $(this).attr('category-id');
                $(this).text(getCategoryName(categoryId));
            });
            function getCategoryName(id) {
                var name = '';
                @foreach ($parent as $item)
                    @foreach ($item->subcategory as $childItem)
                        if (id == '{{ $childItem->id }}') {
                            name = '{{ $childItem->name }} ({{ $item->name }})';
                        }
                    @endforeach
                @endforeach
                return name;
            }
            $('#initial_weight').change(function() {
                var val = $(this).val();
                var afkir = $('#reject_weight').val();
                calculateAfkir(val, afkir);
            });
            calculateAfkir($('#initial_weight').val(), $('#reject_weight').val());
            $('#reject_weight').change(function() {
                var val = $(this).val();
                var initial = $('#initial_weight').val();
                calculateAfkir(initial, val);
            });
            function calculateAfkir(initial,reject){
                // calculate presentase reject from initial
                if(parseInt(reject) > parseInt(initial)){
                    alert('Berat Afkir tidak boleh lebih besar dari Berat Awal');
                    $('#reject_weight').val('');
                    return;
                }
                var result = (reject / initial) * 100;
                // get 2 decimal
                result = result.toFixed(2);
                // check if nan
                if(isNaN(result)){
                    result = 0;
                }
                $('#reject_weight_presentase').text(result+'%');
                // final weight
                var final = initial - reject;
                $('#final_weight').val(final);
            }


            // form product
            $('#item').change(function(){
                var price = $(this).find(':selected').data('price');
                $('input[name="selling_price"]').val(price);
                calculateSubtotal();
            });
            // on selling price change
            $('input[name="selling_price"]').change(function(){
                calculateSubtotal();
            });
            // on qty change
            $('input[name="qty"]').change(function(){
                calculateSubtotal();
            });
            function calculateSubtotal(){
                var qty = $('input[name="qty"]').val();
                var price = $('input[name="selling_price"]').val();
                var total = qty * price;
                // set number format
                total = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(total);
                $('#subtotal').text(total);
            }

            // on click childItem
            $(document).on('click','#childItem',function(){
                var id = $(this).attr('category-id');
                var parent = $(this).attr('parent');
                var item_value = id;
                var price = $(this).attr('price');
                if(price == 0){
                    alert('Harga barang tidak boleh 0');
                    return;
                }
                // check if same item already added
                var exists = false;
                $('.product-item tbody tr').each(function(){
                    var current_item = $(this).find('input[name="subcategory_id[]"]').val();
                    if(current_item == item_value){
                        exists = true;
                    }
                });
                if(exists){
                    alert('Item sudah ada di list');
                    return;
                }

                var name = $(this).attr('category-name');
                var price = $(this).attr('price');
                var qty = 1;
                var subtotal = qty * price;
                var html = '<tr category="'+parent+'">';
                html += '<td>'+name+' <input type="hidden" name="subcategory_id[]" value="'+id+'" /></td>';
                html += '<td class="editable"><input type="number" min="1" class="form-control qty-input" name="qty[]" value="'+qty+'" /><small class="text-danger qty-error d-none">Qty tidak boleh 0 atau kosong</small></td>';
                html += '<td>'+formatRupiah(price)+' <input type="hidden" class="price-input" name="price[]" value="'+price+'" /></td>';
                html += '<td><span class="subtotal">'+formatRupiah(subtotal)+'</span> <input type="hidden" class="subtotal-input" name="subtotal[]" value="'+subtotal+'" /></td>';
                // add remove button
                html += '<td><button type="button" class="btn btn-danger btn-sm remove-item">Hapus</button></td>';
                html += '</tr>';
                // empty hidden
                $('#empty').hide();
                $('#item-list-error').addClass('d-none').text('');
                // make group by category

                $('.product-item tbody').append(html);
            });

            $('.product-item').on('click','.remove-item',function(){
                $(this).closest('tr').remove();
                // check all item removed
                if($('.product-item tbody tr').not('#empty').length == 0){
                    $('#empty').show();
                }
            });
        });

        // on change #supplier_id
        $('#supplier_id').change(function(){
            var tax = $(this).find(':selected').attr('tax');
            $('#tax').val(tax);
        });

        function recalculateRow($row) {
            var $qtyInput = $row.find('.qty-input');
            var rawQty = $qtyInput.val();
            var qty = parseFloat(rawQty);
            var price = parseFloat($row.find('.price-input').val()) || 0;
            var $errorEl = $row.find('.qty-error');

            if (rawQty === '' || isNaN(qty) || qty <= 0) {
                $qtyInput.addClass('parsley-error is-invalid');
                $errorEl.text('Qty tidak boleh 0 atau kosong').removeClass('d-none').addClass('d-block');
                $row.find('.subtotal-input').val(0);
                $row.find('.subtotal').text(formatRupiah(0));
                return false;
            }

            $qtyInput.removeClass('parsley-error is-invalid');
            $errorEl.addClass('d-none').removeClass('d-block');
            var subtotal = qty * price;
            $row.find('.subtotal-input').val(subtotal);
            $row.find('.subtotal').text(formatRupiah(subtotal));
            return true;
        }

        // Hitung subtotal real-time saat mengetik atau mengubah qty
        $(document).on('input change', '.qty-input', function(){
            recalculateRow($(this).closest('tr'));
        });

        $('#formid').on('keydown keypress', function(e) {
            var keyCode = e.keyCode || e.which;
            if (keyCode === 13) {
                if($(e.target).hasClass('qty-input')){
                    recalculateRow($(e.target).closest('tr'));
                    var index = $('input[name="qty[]"]').index(e.target);
                    $('input[name="qty[]"]').eq(index+1).focus();
                }
                e.preventDefault();
                return false;
            }
        });

        $('#formid').on('submit', function(e) {
            var $items = $('input[name="subcategory_id[]"]');
            if ($items.length === 0) {
                e.preventDefault();
                $('#item-list-error').text('Minimal harus ada 1 jenis barang!').removeClass('d-none');
                return false;
            }
            $('#item-list-error').addClass('d-none').text('');

            var firstInvalid = null;
            $('.product-item tbody tr').not('#empty').each(function() {
                if (!recalculateRow($(this)) && !firstInvalid) {
                    firstInvalid = $(this).find('.qty-input');
                }
            });

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus();
                return false;
            }
        });
    </script>

@endpush
@endsection
