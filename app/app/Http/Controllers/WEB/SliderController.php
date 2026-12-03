<?php

namespace App\Http\Controllers\WEB;

use App\Http\Controllers\Controller;
use App\Http\Resources\SliderResource;
use App\Models\Slider;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class SliderController extends Controller
{

    public function index()
    {
        return view('slider.index');
    }

    public function data(Request $request)
    {
                // Extract pagination and sorting information from the nested structure
        $currentPage = $request->input('pagination.page', 1);
        $perPage = $request->input('pagination.perpage', 10); // Set a default page size if not provided
        $sortField = $request->input('sort.field', 'id'); // Set a default sorting field
        $sortOrder = $request->input('sort.sort', 'asc');

        $slidersQuery = Slider::query();

        // Apply sorting based on the request
        if ($sortField && $sortOrder) {
            $slidersQuery->orderBy('id', $sortOrder);
        }

        // Get the paginated results
        $orders = $slidersQuery->paginate($perPage, ['*'], 'page', $currentPage);

        // Transform the paginated results into a resource collection
        $data = SliderResource::collection($orders);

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

        return view('slider.add');
    }

    public function store(Request $request)
    {
        /** @var array */
        $data = $request->all();

        /** @var Slider */
        $slider = Slider::create(['order' => $request->order]);
        $slider->addMedia($request->image)->toMediaCollection('slider');

        if($slider)
        {
            Session::flash('toastr' , 'success');
            Session::flash('toastr_title', 'نجاح');
            Session::flash('toastr_message' , 'تمت العملة بنجاح');
            return redirect()->route('sliders.index');
        }

    }

    public function delete(int $id)
    {
        try{
            /** @var Slider */
            $slider = Slider::find($id);
            $slider->delete();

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
}
