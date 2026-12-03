<?php

namespace App\Http\Controllers\API;

use App\Actions\Order\CreateOrderAction;
use App\DTOs\OrderData;
use App\DTOs\OrderItemData;
use App\Enums\CancelActor;
use App\Enums\OrderStatus;
use App\Exceptions\AlreadyHasOrderException;
use App\Helpers\ApiResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\CreateOrderRequest;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Inventory\InventoryGrpcClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    use ApiResponseHelper;

    public function __construct(private InventoryGrpcClient $inventory) {

    }
    public function orderDetails($id)
    {
        /** @var Order */
        $relations = ['orderItems', 'orderItems.product'];
        if (config('perf.eager_loading')) {
            $relations[] = 'orderItems.product.media';
        }

        $order = Order::with($relations)->where('user_id', Auth::id())->find($id);
        if(!$order)
        {
            return $this->notFoundResponse(trans('response.failed'));
        }
        return $this->okResponse(OrderResource::make($order));
    }

    public function userOrders()
    {
        /** @var User */
        $user = Auth::user();

        $orders = $user->myOrders()->orderBy('created_at','desc')->paginate(10);
        return $this->okResponse([
            'data' => OrderResource::collection($orders->items()),
            'paginator' => $this->formatPaginationObject($orders)
        ]);
    }

    public function create(CreateOrderRequest $request)
    {
        /** @var OrderData */
        $orderData = OrderData::from($request->validated());

        /** @var list<OrderItemData> */
        $orderItemsData = [];
        foreach ($request->items as $value) {

            $orderItemsData[] = OrderItemData::from($value);
        }

        try {
            $result = app(CreateOrderAction::class)->execute($orderData, $orderItemsData);

            return $this->okResponse(OrderResource::make($result), trans('response.order_created_successfully'));
        } catch(AlreadyHasOrderException $ex) {

            return $this->failedResponse(trans('response.user_already_has_order'));
        }
        catch (\Exception $ex) {

            return $this->failedResponse(trans('response.error_while_creating_order'));
        }


    }

    public function cancel(CancelOrderRequest $request)
    {
        DB::beginTransaction();
        try {
            /** @var User */
            $user = Auth::user();
            /** @var Order */
            $order = Order::where('user_id', $user->id)->where('id',$request->id)->whereNotIn('status' , [OrderStatus::CANCELED, OrderStatus::ON_THE_WAY, OrderStatus::SUCCESS])->first();


            $order->status = OrderStatus::CANCELED;
            $order->cancel_by = CancelActor::USER;
            $order->cancel_reason = $request->reason;
            $order->save();
            // $this->inventory->releaseReservation($order->id);
            DB::commit();
            return $this->okResponse([],trans('response.success'));
        } catch (\Exception $ex) {

            DB::rollback();
            return $this->failedResponse(trans('response.failed'));
        }
    }



}
