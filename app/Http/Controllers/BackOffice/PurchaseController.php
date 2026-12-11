<?php

namespace App\Http\Controllers\BackOffice;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SubCategory;
// suppliers
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
// import purchase
use App\Models\Purchase;
// import purchase detail
use App\Models\PurchaseDetail;
use Illuminate\Support\Facades\Artisan;
/**
 * model block
 */
class PurchaseController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        //
        $start_Date =  $request->start_date ?? date('Y-m-d', strtotime('first day of january this year'));
        // get end date last date and month of this year
        $end_Date =  $request->end_date ?? date('Y-m-d', strtotime('last day of December this year'));
        $year = date('Y', strtotime($start_Date));
        $data = Purchase::with('supplier')
        ->whereDate('created_at', '>=', $start_Date)
        ->whereDate('created_at', '<=', $end_Date)
        ->orderBy('created_at', 'desc')->get();
        $title = 'List Data Pembelian';
        return view('pages.backoffice.purchase.index', compact('data','start_Date', 'end_Date', 'title', 'request'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
        $title = 'Tambah Data Pembelian';
        $checkLatestPurchase = Purchase::latest()->first();
        // get last number invoice_number
        $inv = explode('-', $checkLatestPurchase?->invoice_number)[0] ?? 0;
        // get last character of invoice number
        $last = substr($inv, -1) ?? 0;
        if($last == ""){
            $last = 0;
        }
        $invoice_number = date('Ymd').($last + 1);
        // add rand number to invoice number
        $data = (object)[
            'name'              => '',
            'supplier_id'       => '',
            'invoice_number'    => $invoice_number,
            'invoice_code'      => '',
            'invoice_date'      => '',
            'initial_weight'    => '',
            'final_weight'      => '',
            'reject_weight'     => '',
            'subtotal'         => '',
            'tax'              => '',
            'total'            => '',
            'description'       => '',
            'phase'            => 'draft',
            'status'            => '',
            'category_id'       => '',
            'purchase_price'    => '',
            'qty'               => '1',
            'selling_price'     => '',
            'type'              => 'create',
        ];
        $suppliers = Supplier::all();
        $categories = SubCategory::with('category')->get();
        $parent = Category::with('subcategory')->get();
        // dd($parent->toArray());
        return view('pages.backoffice.purchase.form', compact('categories','title', 'data','suppliers', 'parent'));
    }

    public function nota($id)
    {
        $data = Purchase::with('supplier', 'purchase_detail','purchase_detail.subcategory','purchase_detail.subcategory.category')->find($id);
        // group purchase detail with category
        $detail = [];
        // $data->purchase_detail = $data->purchase_detail->sortBy('subcategory_id');
        foreach ($data->purchase_detail as $key => $purchase) {
            $detail[$purchase->subcategory?->category?->id][] = $purchase;
        }
        // sort $detail key asc
        ksort($detail);
        // change key to value
        $detailChange = [];
        foreach ($detail as $key => $value) {
            $model = Category::find($key);
            $detailChange[$model->name] = $value;
        }

        $data->detail = $detailChange;
        $title = 'Detail Data Pembelian';
        $pdf = \PDF::loadView('pages.backoffice.purchase.nota', compact('data', 'title'));
        return $pdf->stream('invoice-'.$data->invoice_number.'.pdf');
    }
    public function print($id)
    {
        $data = Purchase::with('supplier', 'purchase_detail','purchase_detail.subcategory','purchase_detail.subcategory.category')->find($id);
        // group purchase detail with category
        $detail = [];
        // $data->purchase_detail = $data->purchase_detail->sortBy('subcategory_id');
        foreach ($data->purchase_detail as $key => $purchase) {
            $detail[$purchase->subcategory?->category?->id][] = $purchase;
        }
        // sort $detail key asc
        ksort($detail);
        // change key to value
        $detailChange = [];
        foreach ($detail as $key => $value) {
            $model = Category::find($key);
            $detailChange[$model->name] = $value;
        }

        $data->detail = $detailChange;
        $title = 'Detail Data Pembelian';
        $pdf = \PDF::loadView('pages.backoffice.purchase.pdf', compact('data', 'title'));
        return $pdf->stream('invoice-'.$data->invoice_number.'.pdf');
    }

    public function report(Request $request){
        $suppliers = Supplier::all();
        $head_supplier = Supplier::where('parent_id', null)->get();
        $data = (object)[];
        $start_date = '';
        $reject_weight_presentase = '';
        $start_date = $request->start_date;
        $end_date = $request->end_date;
        if($request->search){
            $param = $request->toArray();
            return redirect(route('purchase.allPrint', $param));
        }
        if($request->supplier_id){
            $date = date('Ymd', strtotime($request->date));
            $list = Purchase::with('supplier', 'purchase_detail','purchase_detail.subcategory','purchase_detail.subcategory.category')
            ->where('supplier_id', $request->supplier_id)
            ->where('invoice_number', 'like','%'.$date.'%')->get();
            $data = [];
            foreach ($list as $key => $item) {

                $detail = [];
                $item->purchase_detail = $item->purchase_detail->sortBy('subcategory_id');
                foreach ($item->purchase_detail as $key => $purchase) {
                    $detail[$purchase->subcategory->category->name][] = $purchase;
                }
                $item->detail = $detail;
                $data[] = $item;
            }
            $reject_weight_presentase = number_format(($list->sum('reject_weight') / ($list->sum('final_weight') == 0 ? 1 : $list->sum('final_weight')) * 100), 2);
        }

        $category = Category::all();

        $supplier_id = $request->supplier_id;

        $title = 'Laporan Data Pembelian';
        return view('pages.backoffice.purchase.report', compact('data', 'head_supplier','title', 'suppliers','reject_weight_presentase', 'supplier_id', 'request', 'category'));
    }

    public function backup(Request $request){
       try {
            // backup table category
            $tables = ['categories', 'sub_categories', 'suppliers', 'purchases', 'purchase_details'];
            $fileName = 'backup-'.date('Y-m-d-H-i-s').'.sql';
            $path = storage_path('app/public/backup/'.$fileName);
            $tables = implode(' ', $tables);

            // run artisan command to backup database
            Artisan::call('db:backup', [
                '--tables' => $tables,
                '--destination' => 'local',
                '--destinationPath' => 'backup/'.$fileName,
                '--compression' => 'gzip',
            ]);
            // download file
            return response()->download($path)->deleteFileAfterSend(true);

       } catch (\Throwable $th) {
            //throw $th;
            return back()->with('failed', 'Gagal backup database!'.$th->getMessage());
       }
    }

    public function allPrint(Request $request){
        $request->start_date = str_replace('/', '-', $request->start_date);
        $request['start_date'] = str_replace('/', '-', $request->start_date);
        $request->end_date = str_replace('/', '-', $request->end_date);
        $request['end_date'] = str_replace('/', '-', $request->end_date);
        if($request->start_date == "" || $request->end_date == ""){
            $start_date = date('Y-m-d');
            $end_date = date('Y-m-d');
            $request->merge([
                'start_date' => $start_date,
                'end_date' => $end_date
            ]);
        }
        $title = 'Laporan Pembelian';
        $view = 'pages.backoffice.purchase.allpdf';
        $data = [];
        $supplier = null;
        if($request->report_type == 'mutu'){
            $view = 'pages.backoffice.purchase.category';
            $category = Category::with('subcategory', 'subcategory.purchaseDetails','subcategory.purchaseDetails.purchase')->orderBy('id', 'asc');
            $list = (object)[];
            $qty = 0;
            if($request->category_id){
                $category = $category->find($request->category_id);
                // filter by start date and end date
                if($request->start_date && $request->end_date){
                    $category->subcategory = $category->subcategory->filter(function($item) use ($request){
                        $item->qty = $item->purchaseDetailsFilter()->sum('qty');
                        return $item;
                    });
                }else{
                    // sum qty in purchase detail subcategory
                    $category->subcategory->map(function($item){
                        $item->qty = $item->purchaseDetails->sum('qty');
                        return $item;
                    });
                }
               
                $list = $category->subcategory;
                $qty = $list->sum('qty');
            }else{
                // filter by start date and end date
                if($request->start_date && $request->end_date){
                    $category->whereHas('subcategory.purchaseDetails.purchase', function($query) use ($request){
                        $from = date('Y-m-d', strtotime($request->start_date));
                        $to = date('Y-m-d', strtotime($request->end_date));
                        $query->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to);
                    });
                }
                $category = $category->get();
                $list = [];
                foreach ($category as $key => $item) {
                    // $item->qty = $item->subcategory->sum('qty');
                    foreach ($item->subcategory as $key => $sub) {
                        $sub->qty = ($request->start_date && $request->end_date)
                            ? $sub->purchaseDetailsFilter()->sum('qty')
                            : $sub->purchaseDetails->sum('qty');
                        $list[] = $sub;
                        $qty += $sub->qty;
                    }
                }

            }
            $data = [
                'data' => $list,
                'category' => $category,
                'qty' => $qty,
            ];

        }else if($request->report_type == 'rincian'){
            $supplier_id = $request->supplier_id;
            $head_supplier_id = $request->head_supplier_id;
            $supplier = Supplier::find($supplier_id);
            $view = 'pages.backoffice.purchase.rincian';
            $category = Purchase::with('supplier', 'purchase_detail','purchase_detail.subcategory','purchase_detail.subcategory.category');
            
            if($supplier_id){
                $category->where('supplier_id', $supplier_id);
            }
            if($head_supplier_id){
                $supplier = Supplier::find($head_supplier_id);
                $category->where(function($query) use ($head_supplier_id){
                    $query->whereHas('supplier', function($q) use ($head_supplier_id){
                        $q->where('parent_id', $head_supplier_id);
                    })
                    ->orWhere('supplier_id', $head_supplier_id);
                });
            }
            if($request->start_date && $request->end_date){
                $from = date('Y-m-d', strtotime($request->start_date));
                $to = date('Y-m-d', strtotime($request->end_date));
                $category->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to);
            }
            $category = $category->get();
            $list = [];
            foreach ($category as $key => $item) {
                $detail = [];
                $item->purchase_detail = $item->purchase_detail->sortBy('subcategory_id');
                foreach ($item->purchase_detail as $key => $purchase) {
                    // if exist replace qty and subtotal
                    if(isset($list[$item->id])){
                        $list[$item->id]->qty += $purchase->qty ?? 0;
                        $list[$item->id]->subtotal += $purchase->subtotal ?? 0;
                    }else{
                        if($purchase->subcategory?->name != null || $purchase->subcategory?->name != ''){
                            $list[$item->id] = (object)[
                                'name' => $item->supplier?->name_alias,
                                'id' => $item->id,
                                'qty' => $purchase->qty,
                                'price' => $purchase->price,
                                'invoice_number' => $item->invoice_number,
                                'subtotal' => $purchase->subtotal,
                                'invoice_date' => $item->invoice_date,
                            ];
                        }
                    }
                    array_filter($list);

                }
                // $list[] = $detail;
            }
            ksort($list);
            // list
            $list = collect($list)->values()->all();
            // order by category id asc
            $data = [
                'data' => $list,
                'supplier' => $supplier,
                'qty' => array_sum(array_column($list, 'qty')) == 0 ? 1 : array_sum(array_column($list, 'qty')),
                'subtotal' => array_sum(array_column($list, 'subtotal')),
            ];
        }else if($request->report_type == 'rekapitulasi'){
            $view = 'pages.backoffice.purchase.rekapitulasi';
            $title = 'Laporan Rekapitulasi Pembelian';
            $purchases = Purchase::with(['supplier', 'purchase_detail']);
            if($request->start_date && $request->end_date){
                $from = date('Y-m-d', strtotime($request->start_date));
                $to = date('Y-m-d', strtotime($request->end_date));
                $purchases->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to);
            }
            $purchases = $purchases->get();

            $grouped = [];
            foreach ($purchases as $item) {
                $supplierId = $item->supplier_id;
                $supplierName = $item->supplier?->name_alias ?? '-';

                $initialWeight = (float) str_replace(',', '', $item->initial_weight);
                $rejectWeight = (float) str_replace(',', '', $item->reject_weight);
                $finalWeight = (float) str_replace(',', '', $item->final_weight);
                $barangMasuk = (float) $item->purchase_detail->sum('qty');
                $susut = $finalWeight - $barangMasuk;
                if ($susut < 0) {
                    $susut = max(0, ($initialWeight - $rejectWeight) - $barangMasuk);
                }
                $nilaiTransaksi = (float) $item->subtotal;

                if (!isset($grouped[$supplierId])) {
                    $grouped[$supplierId] = (object)[
                        'supplier_id' => $supplierId,
                        'name' => $supplierName,
                        'berat_kiriman' => 0,
                        'berat_afkir' => 0,
                        'susut' => 0,
                        'barang_masuk' => 0,
                        'nilai_transaksi' => 0,
                    ];
                }

                $grouped[$supplierId]->berat_kiriman += $initialWeight;
                $grouped[$supplierId]->berat_afkir += $rejectWeight;
                $grouped[$supplierId]->susut += $susut;
                $grouped[$supplierId]->barang_masuk += $barangMasuk;
                $grouped[$supplierId]->nilai_transaksi += $nilaiTransaksi;
            }

            $list = collect($grouped)->sortBy('name')->values()->all();

            $total_kiriman = array_sum(array_column($list, 'berat_kiriman'));
            $total_afkir = array_sum(array_column($list, 'berat_afkir'));
            $total_susut = array_sum(array_column($list, 'susut'));
            $total_barang_masuk = array_sum(array_column($list, 'barang_masuk'));
            $total_nilai = array_sum(array_column($list, 'nilai_transaksi'));

            $data = [
                'data' => $list,
                'total_kiriman' => $total_kiriman,
                'total_afkir' => $total_afkir,
                'total_susut' => $total_susut,
                'total_barang_masuk' => $total_barang_masuk,
                'total_nilai' => $total_nilai,
            ];
        }else{
            $supplier_id = $request->supplier_id;
            $head_supplier_id = $request->head_supplier_id;
            $supplier = Supplier::find($supplier_id);
            $view = 'pages.backoffice.purchase.supplier';
            $category = Purchase::with('supplier', 'purchase_detail','purchase_detail.subcategory','purchase_detail.subcategory.category');
            if($request->start_date && $request->end_date){
                $from = date('Y-m-d', strtotime($request->start_date));
                $to = date('Y-m-d', strtotime($request->end_date));
                $category->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to);
            }
            if($supplier_id){
                $category->where('supplier_id', $supplier_id);
            }
            if($head_supplier_id){
                $supplier = Supplier::find($head_supplier_id);
                $category->where(function($query) use ($head_supplier_id){
                    $query->whereHas('supplier', function($q) use ($head_supplier_id){
                        $q->where('parent_id', $head_supplier_id);
                    })
                    ->orWhere('supplier_id', $head_supplier_id);
                });
            }
            $category = $category->get();
            $list = [];
            foreach ($category as $key => $item) {
                $detail = [];
                $item->purchase_detail = $item->purchase_detail->sortBy('subcategory_id');
                foreach ($item->purchase_detail as $key => $purchase) {
                    // if exist replace qty and subtotal
                    if(isset($list[$purchase->subcategory?->id])){
                        $list[$purchase->subcategory?->id]->qty += $purchase->qty ?? 0;
                        $list[$purchase->subcategory?->id]->subtotal += $purchase->subtotal ?? 0;
                    }else{
                        if($purchase->subcategory?->name != null || $purchase->subcategory?->name != ''){
                            $list[$purchase->subcategory?->id] = (object)[
                                'name' => $purchase->subcategory?->name,
                                'id' => $purchase->subcategory?->id,
                                'category_id' => $purchase->subcategory?->category_id,
                                'qty' => $purchase->qty,
                                'price' => $purchase->price,
                                'subtotal' => $purchase->subtotal,
                            ];
                        }
                    }
                    array_filter($list);

                }
                
                // $list[] = $detail;
            }
            ksort($list);
            // list
            $list = collect($list)->values()->all();
            // order by category id asc
            $list = collect($list)->sortBy('category_id')->values()->all();
            $data = [
                'data' => $list,
                'supplier' => $supplier,
                'qty' => array_sum(array_column($list, 'qty')) == 0 ? 1 : array_sum(array_column($list, 'qty')),
                'subtotal' => array_sum(array_column($list, 'subtotal')),
            ];
            
        }
        $date = date('Ymd');
        $pdf = \PDF::loadView($view, compact('data', 'title', 'supplier', 'request'));
        return $pdf->stream('invoice-'.$date.'.pdf');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required',
            'invoice_number' => 'required',
            'invoice_code' => 'required',
            'invoice_date' => 'required|date',
            'initial_weight' => 'required',
            'final_weight' => 'required',
            'reject_weight' => 'required',
            'subcategory_id' => 'required|array|min:1',
            'qty' => 'required|array|min:1',
            'qty.*' => 'required|numeric|min:1',
            'price' => 'required|array|min:1',
            'description' => 'nullable',
        ], [
            'subcategory_id.required' => 'Minimal harus ada 1 jenis barang!',
            'qty.*.required' => 'Qty wajib diisi!',
            'qty.*.numeric' => 'Qty harus berupa angka!',
            'qty.*.min' => 'Qty tidak boleh 0 (minimal 1)!',
        ]);

        try {
            DB::beginTransaction();
            [$total, $details] = $this->preparePurchaseDetails($request);
            $invoice_number = $request->invoice_number.'-'.$request->invoice_code;
            // validate invoice number
            $check = Purchase::where('invoice_number', $invoice_number)->first();
            // if ($check) {
            //     return back()->with('failed', 'Nomor invoice sudah ada!');
            // }
            $data = ([
                'supplier_id' => $request->supplier_id,
                'invoice_number' => $invoice_number,
                // invoice date set date format
                'invoice_date' => date('Y-m-d', strtotime($request->invoice_date)),
                'initial_weight' => $request->initial_weight,
                'reject_weight' => $request->reject_weight,
                'final_weight' => $request->final_weight,
                'subtotal' => $total,
                'tax' => $request->tax ?? 0,
                'total' => $total,
                'description' => $request->description ?? '-',
                'status' => 'paid',
                'user_id' => auth()->user()->id,
                'phase' => $request->phase ?? 'draft',
                'created_at' => date('Y-m-d H:i:s', strtotime($request->invoice_date)),
            ]);
            $purchase = Purchase::create($data);
            $purchase_id = $purchase->id;
            foreach ($details as $detail) {
                $detail['purchase_id'] = $purchase_id;
                PurchaseDetail::create($detail);
            }
            DB::commit();
            // redirect to detail
            return redirect('purchase/'.$purchase_id)->with('success', 'Berhasil menambah data!');
        } catch (\Throwable $th) {
            DB::rollBack();
            return back()->withInput()->with('failed', 'Gagal menambah data!'.$th->getMessage());
        }
    }


    public function checkInvoice($invoice)
    {
        $data = Purchase::where('invoice_number', $invoice)->first();
        if ($data) {
            return response()->json(['status' => 'success', 'data' => $data]);
        } else {
            return response()->json(['status' => 'failed', 'message' => 'Data tidak ditemukan!']);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $data = Purchase::with('supplier', 'purchase_detail','purchase_detail.subcategory','purchase_detail.subcategory.category')
        ->find($id);
        // group purchase detail with category
        // order by subcategory id
        // $data->purchase_detail = $data->purchase_detail->sortBy('subcategory_id');
        $detail = [];
        foreach ($data->purchase_detail as $key => $purchase) {
            $detail[$purchase->subcategory?->category?->id][] = $purchase;
        }
        // sort $detail key asc
        ksort($detail);
        // change key to value
        $detailChange = [];
        foreach ($detail as $key => $value) {
            $model = Category::find($key);
            $detailChange[$model->name] = $value;
        }

        $data->detail = $detailChange;
        $title = 'Detail Data Pembelian';
        return view('pages.backoffice.purchase.show', compact('data', 'title'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
        $data = Purchase::with('purchase_detail','purchase_detail.subcategory')->where('id', $id)->first();
        $invoice = explode('-', $data->invoice_number);
        $data->invoice_number = $invoice[0];
        $data->invoice_code = $invoice[1];
        $suppliers = Supplier::all();
        $categories = SubCategory::with('category')->get();
        $title = 'Edit Data Pembelian';
        $data->type = 'edit';
        $parent = Category::with('subcategory')->get();
        if($data->phase == 'draft'){
            // price in purchase detail get from subcategory purchase price
            foreach ($data->purchase_detail as $key => $value) {
                $value->price = $value->subcategory->purchase_price;
                $value->subtotal = $value->price * $value->qty;
            }
        }
        return view('pages.backoffice.purchase.form', compact('data', 'title','suppliers', 'categories','parent'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'supplier_id' => 'required',
            'invoice_number' => 'required',
            'invoice_code' => 'required',
            'invoice_date' => 'required|date',
            'initial_weight' => 'required',
            'final_weight' => 'required',
            'reject_weight' => 'required',
            'subcategory_id' => 'required|array|min:1',
            'qty' => 'required|array|min:1',
            'qty.*' => 'required|numeric|min:1',
            'price' => 'required|array|min:1',
            'description' => 'required',
        ], [
            'subcategory_id.required' => 'Minimal harus ada 1 jenis barang!',
            'qty.*.required' => 'Qty wajib diisi!',
            'qty.*.numeric' => 'Qty harus berupa angka!',
            'qty.*.min' => 'Qty tidak boleh 0 (minimal 1)!',
        ]);
        try {
            DB::beginTransaction();
            [$total, $details] = $this->preparePurchaseDetails($request);
            $invoice_number = $request->invoice_number.'-'.$request->invoice_code;
            // validate invoice number
            $check = Purchase::where('invoice_number', $invoice_number)->count();
            // if ($check > 1) {
            //     return back()->with('failed', 'Nomor invoice sudah ada!');
            // }
            $data = ([
                'supplier_id' => $request->supplier_id,
                'invoice_number' => $invoice_number,
                // invoice date set date format
                'invoice_date' => date('Y-m-d', strtotime($request->invoice_date)),
                'initial_weight' => $request->initial_weight,
                'reject_weight' => $request->reject_weight,
                'final_weight' => $request->final_weight,
                'subtotal' => $total,
                'tax' => $request->tax ?? 0,
                'total' => $total,
                'phase' => $request->phase ?? 'publish',
                'description' => $request->description ?? '-',
                'status' => 'paid',
                'user_id' => auth()->user()->id,
                'created_at' => date('Y-m-d H:i:s', strtotime($request->invoice_date)),
            ]);
            $purchase = Purchase::find($id)->update($data);
            $purchase_id = $id;
            Purchase::find($id)->purchase_detail()->forceDelete();
            foreach ($details as $detail) {
                $detail['purchase_id'] = $purchase_id;
                PurchaseDetail::create($detail);
            }
            DB::commit();
            return redirect('purchase/'.$id)->with('success', 'Berhasil mengubah data!');
        } catch (\Throwable $th) {
            DB::rollBack();
            return back()->withInput()->with('failed', 'Gagal mengubah data!'.$th->getMessage());
        }
    }

    /**
     * Hitung subtotal per item dan total keseluruhan di server.
     */
    private function preparePurchaseDetails(Request $request): array
    {
        $total = 0;
        $details = [];
        foreach ($request->subcategory_id as $key => $subcategoryId) {
            $qty = (float) ($request->qty[$key] ?? 0);
            $price = (float) ($request->price[$key] ?? 0);
            $subtotal = $qty * $price;
            $total += $subtotal;
            $details[] = [
                'subcategory_id' => $subcategoryId,
                'qty' => $qty,
                'price' => $price,
                'subtotal' => $subtotal,
            ];
        }
        return [$total, $details];
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            DB::beginTransaction();
            $purchase = Purchase::findOrFail($id);
            $purchase->purchase_detail()->delete();
            $purchase->delete();
            DB::commit();
            return redirect('purchase')->with('success', 'Berhasil menghapus data pembelian!');
        } catch (\Throwable $th) {
            DB::rollBack();
            return back()->with('failed', 'Gagal menghapus data! ' . $th->getMessage());
        }
    }

    public function restore($id)
    {
        try {
            DB::beginTransaction();
            $purchase = Purchase::withTrashed()->findOrFail($id);
            $purchase->restore();
            $purchase->purchase_detail()->withTrashed()->restore();
            DB::commit();
            return redirect('purchase')->with('success', 'Berhasil mengembalikan data pembelian!');
        } catch (\Throwable $th) {
            DB::rollBack();
            return back()->with('failed', 'Gagal mengembalikan data! ' . $th->getMessage());
        }
    }
}
