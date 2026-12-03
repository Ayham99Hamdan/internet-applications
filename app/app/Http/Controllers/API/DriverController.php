<?php

namespace App\Http\Controllers\API;

use App\Enums\OrderStatus;
use App\Helpers\ApiResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DriverController extends Controller
{
    use ApiResponseHelper;

    public function getOrderStatus()
    {
        return $this->okResponse([
            [
                'status' => OrderStatus::CONFIRMED,
                'label'  => trans('order_status.driver_' . OrderStatus::CONFIRMED)
            ],
            [
                'status' => OrderStatus::ON_THE_WAY,
                'label'  => trans('order_status.driver_' . OrderStatus::ON_THE_WAY)
            ],
            [
                'status' => OrderStatus::SUCCESS,
                'label'  => trans('order_status.driver_' . OrderStatus::SUCCESS)
            ],
            [
                'status' => OrderStatus::CANCELED,
                'label'  => trans('order_status.driver_' . OrderStatus::CANCELED)
            ]
        ]);
    }

    public function getOrdersByStatus(string $status)
    {
        try {
            if(in_array($status, OrderStatus::toArray()))
            {
                /** @var User */
                $user = Auth::user();

                /** @var Order */
                $orders = $user->driverOrders()->where('status' , $status)->paginate(10);

                return $this->okResponse([
                    'data' => OrderResource::collection($orders->items()),
                    'paginator' => $this->formatPaginationObject($orders)
                ]);
            } else
                throw new Exception(trans('response.invalid_order_status'));
        } catch (\Exception $ex) {
            return $this->failedResponse($ex->getMessage());
        }

    }
}
