<?php

namespace App\Http\Controllers\WEB;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Services\Inventory\InventoryGrpcClient;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use \Str;

class ProductController extends Controller
{

    public function __construct(  private InventoryGrpcClient $inventory) {}
    public function index() {

        // $response = $this->inventory->getAvailableStock(7);

        // $available_quantity = $response->getAvailableQuantity();

        // dd($available_quantity);
        Log::info('CORRELATION_TEST', [
            'endpoint' => request()->path(),
        ]);
        return response('',500);
        return view('product.index');
    }

    public function data(Request $request)
    {
                // Extract pagination and sorting information from the nested structure
        $currentPage = $request->input('pagination.page', 1);
        $perPage = $request->input('pagination.perpage', 10); // Set a default page size if not provided
        $sortField = $request->input('sort.field', 'id'); // Set a default sorting field
        $sortOrder = $request->input('sort.sort', 'asc');

        $productQuery = Product::query()->with([
        'category',
        'media',
    ]);

        // Apply sorting based on the request
        if ($sortField && $sortOrder) {
            $productQuery->orderBy('id', $sortOrder);
        }

        // Get the paginated results
        $orders = $productQuery->paginate($perPage, ['*'], 'page', $currentPage);

        // Transform the paginated results into a resource collection
        // foreach ($orders as $order) {

        //        $response = $this->inventory->getAvailableStock($order->id);

        //         $order->quantity = $response->getAvailableQuantity();


        // }

        $product_ids = $orders->pluck('id');
        $response = $this->inventory->getAvailableStocks($product_ids->toArray());
        $items =  $response->getItems();
        foreach ($items as $item) {
            $orders->where('id', $item->getProductId())->each(function  ($p) use ($item){
                $p->quantity = $item->getAvailableQuantity();
            });
        }
        $data = ProductResource::collection($orders);

         // Calculate the actual total pages based on total and perpage
        $totalPages = ceil($orders->total() / $perPage);

        // Return the paginated response
        return response()->json([
            'meta' => [
                'page' => $orders->currentPage(),
                'pages' => $totalPages,
                'perpage' => $perPage,
                'total' => $orders->total(),
                'sort' => $sortOrder,
                'field' => $sortField
            ],
            'data' => $data
        ]);
    }

    public function create()
    {
        $categories = Category::all();
        return view('product.add', compact([
            'categories'
        ]));
    }

    public function store(Request $request)
    {

        /** @var array */
        $data = $request->all();

        try {
            DB::beginTransaction();

        /** @var Product */
        $product = Product::create($request->except('image'));
        $product->addMedia($request->image)->toMediaCollection('product');

        if($product)
        {

            $response = $this->inventory->createInventoryItem(12);

            Session::flash('toastr' , 'success');
            Session::flash('toastr_title', 'نجاح');
            Session::flash('toastr_message' , 'تمت العملة بنجاح');
            DB::commit();
            return redirect()->route('products.index');
        }

        } catch (\Throwable $th) {
            DB::rollback();
            Session::flash('toastr' , 'error');
            Session::flash('toastr_title', 'خطأ');
            Session::flash('toastr_message' , 'خطا غير معروف');
            return redirect()->back();
        }
    }

    public function edit(int $id)
    {
            /** @var Product */
            $product = Product::find($id);
            if($product)
            {
                $categories = Category::all();
                return view('product.edit', compact('product', 'categories'));
            }

            Session::flash('toastr' , 'error');
            Session::flash('toastr_title', 'خطأ');
            Session::flash('toastr_message' , 'البيانات المطلوبة غير موجودة');


            return redirect()->route('products.index');
    }

    public function update(Request $request, int $id)
    {
        /** @var Product */
        $product = Product::find($id);
        if($product)
        {
            try {
               $product->update($request->except('image'));

               if($request->has('image'))
               {
                $product->media()->delete();
                $product->addMedia($request->image)->toMediaCollection('product');

               }

                Session::flash('toastr' , 'success');
                Session::flash('toastr_title', 'نجاح');
                Session::flash('toastr_message' , 'تمت العملة بنجاح');
                return redirect()->route('products.index');
            } catch (\Throwable $th) {
                //throw $th;
            }

        }

        Session::flash('toastr' , 'error');
        Session::flash('toastr_title', 'خطأ');
        Session::flash('toastr_message' , 'حدث خطأ عند عملية التعديل');
        return redirect()->back();

    }

    public function delete(int $id)
    {
        try{
            /** @var Product */
            $product = Product::find($id);
            $product->delete();

            Session::flash('toastr' , 'success');
            Session::flash('toastr_title', 'نجاح');
            Session::flash('toastr_message' , 'تمت العملة بنجاح');

        } catch (Exception $ex)
        {
            Session::flash('toastr' , 'error');
            Session::flash('toastr_title', 'خطأ');
            Session::flash('toastr_message' , 'حدث خطأ عند عملية الحذف');
        }
        return response()->json([
            'deleted'
        ]);
    }

    public function addStockPage(int $id)
    {
        return view('product.add_quantity', compact('id'));
    }

    public function addQuantity(int $id){

        /** @var Product */
        $product = Product::find($id);
        if($product)
        {

            try {
                $response = $this->inventory->addStock($product->id, request()->quantity, Str::random(10), '');

                Session::flash('toastr' , 'success');
                Session::flash('toastr_title', 'نجاح');
                Session::flash('toastr_message' , 'تمت العملة بنجاح');
                return redirect()->route('products.index');
            } catch (\Throwable $th) {
                //throw $th;
                Session::flash('toastr' , 'error');
                Session::flash('toastr_title', 'خطأ');
                Session::flash('toastr_message' , 'حدث خطأ بعمليه الاضافه الى المخزون');
                return redirect()->back();
            }
    }
}

}
