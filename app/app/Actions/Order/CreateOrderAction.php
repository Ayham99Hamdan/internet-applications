<?php

namespace App\Actions\Order;

use App\DTOs\OrderData;
use App\DTOs\OrderItemData;
use App\Enums\OrderStatus;
use App\Exceptions\AlreadyHasOrderException;
use App\Models\Order;
use App\Models\Product;
use App\Services\Inventory\InventoryGrpcClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Jobs\SendOrderConfirmationEmail;
use App\Events\OrderCreated;

class CreateOrderAction {

    public function __construct(private InventoryGrpcClient $inventory)
    {

    }

    /** @param OrderData $data
     *  @param list<OrderItemData> $order_items
     */
    public function execute(OrderData $data, $order_items)
    {
         /** @var User */
        $user = Auth::user();
        $data->userId = $user->id;

        /** @var Order */

        // $openStatuses = array_values(array_diff(OrderStatus::toArray(), [OrderStatus::CANCELED, OrderStatus::SUCCESS]));
        // $has_order = Order::where('user_id', $user->id)->whereIn('status', $openStatuses)->first();

        // if($has_order)
        // {
        //     throw new AlreadyHasOrderException();
        // }

        DB::beginTransaction();

        $order = null;

        try {
            $order = Order::create($data->toArray());

            $array_for_inventory = [];
            $part_cost = 0;

            foreach ($order_items as $item) {
                $product = Product::findOrFail($item->productId);

                $part_cost += $item->quantity * $product->price;

                $order->orderItems()->create($item->toArray());

                $array_for_inventory[] = [
                    'product_id' => $item->productId,
                    'quantity' => $item->quantity,
                ];
            }

            $this->inventory->reserveStock($order->id, $array_for_inventory);

            $delivery_cost = 0;

            $order->full_cost = $part_cost + $delivery_cost;
            $order->save();

            $order->load(['orderItems', 'orderItems.product', 'user']);

            DB::commit();

            OrderCreated::dispatch($order);

            $correlationId = request()->attributes->get('correlation_id');

            SendOrderConfirmationEmail::dispatch($order->id, $correlationId);


            return $order;

        } catch (\Throwable $th) {

            DB::rollBack();

            if ($order) {
                try {
                $this->inventory->releaseReservation($order->id);
                } catch (\Throwable $releaseException) {
                    report($releaseException);
                }
            }

            throw $th;
        }



    }
}
