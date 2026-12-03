<?php

namespace App\Http\Controllers\WEB;

use App\Enums\OrderStatus;
use App\Events\OrderUpdated;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\Inventory\InventoryGrpcClient;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class OrderController extends Controller
{

    public function __construct(private InventoryGrpcClient $inventory)
    {

    }
    public function index() {
        return view('order.index');
    }

    public function data(Request $request)
    {
                // Extract pagination and sorting information from the nested structure
        $currentPage = $request->input('pagination.page', 1);
        $perPage = $request->input('pagination.perpage', 10); // Set a default page size if not provided
        $sortField = $request->input('sort.field', 'id'); // Set a default sorting field
        $sortOrder = $request->input('sort.sort', 'asc');

        // Requirement 3 (N+1): UserResource prints the user's role, so the roles
        // must come with the users ("user.roles"), not one query per order row.
        $orderQuery = Order::query()->with(config('perf.eager_loading') ? 'user.roles' : 'user');

        // Apply sorting based on the request
        if ($sortField && $sortOrder) {
            $orderQuery->orderBy('id', $sortOrder);
        }

        // Get the paginated results
        $orders = $orderQuery->paginate($perPage, ['*'], 'page', $currentPage);

        // Transform the paginated results into a resource collection
        $data = OrderResource::collection($orders);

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

        /** @var Product */
        $product = Product::create($request->except('image'));
        $product->addMedia($request->image)->toMediaCollection('product');

        if($product)
        {
            Session::flash('toastr' , 'success');
            Session::flash('toastr_title', 'نجاح');
            Session::flash('toastr_message' , 'تمت العملة بنجاح');
            return redirect()->route('products.index');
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

    public function cancel(int $id)
    {
        DB::beginTransaction();
        try{
            /** @var Order */
            $order = Order::where('id', $id)->whereNot('status' , OrderStatus::CANCELED)->first();
            $order->update(['status' => OrderStatus::CANCELED, 'cancel_reason' => 'تم الإلغاء من قبل الإدارة']);

            Session::flash('toastr' , 'success');
            Session::flash('toastr_title', 'نجاح');
            Session::flash('toastr_message' , 'تمت العملة بنجاح');

            $this->inventory->releaseReservation($order->id);
            DB::commit();

            OrderUpdated::dispatch($order->fresh());

        } catch (Exception $ex)
        {

            DB::rollBack();
            Session::flash('toastr' , 'error');
            Session::flash('toastr_title', 'خطأ');
            Session::flash('toastr_message' , 'حدث خطأ عند عملية الإلغاء');
        }
        return response()->json([
            'canceled'
        ]);
    }

    public function success(int $id)
    {
        try{
            /** @var Order */
            $order = Order::where('id' , $id)->whereNotIN('status' , [OrderStatus::CANCELED, OrderStatus::SUCCESS])->first();
            $order->update(['status' => OrderStatus::SUCCESS]);

            Session::flash('toastr' , 'success');
            Session::flash('toastr_title', 'نجاح');
            Session::flash('toastr_message' , 'تمت العملة بنجاح');
            $this->inventory->confirmReservation($order->id);

        } catch (Exception $ex)
        {
            Session::flash('toastr' , 'error');
            Session::flash('toastr_title', 'خطأ');
            Session::flash('toastr_message' , 'حدث خطأ عند عملية التسليم');
        }

        return redirect()->back();
    }

    public function details(int $id)
    {
        /** @var Order */
        $order = Order::with('orderItems')->where('id', $id)->first();
        if($order)
        {
            return view('order.details', compact('order'));
        }
        Session::flash('toastr' , 'error');
        Session::flash('toastr_title', 'خطأ');
        Session::flash('toastr_message' , 'الطلب غير موجود');
        return redirect()->back();

    }
}
