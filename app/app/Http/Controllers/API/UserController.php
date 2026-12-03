<?php

namespace App\Http\Controllers\API;

use App\Actions\Auth\LoginAction;
use App\Actions\Auth\RegisterUserAction;
use App\Actions\User\UpdateUserProfileAction;
use App\DTOs\LoginData;
use App\DTOs\UserData;
use App\Enums\OrderStatus;
use App\Helpers\ApiResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\CheckMobileRequest;
use App\Http\Requests\API\LoginUserRequest;
use App\Http\Requests\API\RegisterUserRequest;
use App\Http\Requests\API\UpdateProfileRequest;
use App\Http\Resources\NotificationResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\SliderResource;
use App\Http\Resources\UserResource;
use App\Models\Product;
use App\Models\Slider;
use App\Notifications\WelcomeNotification;
use App\Support\CatalogCache;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    use ApiResponseHelper;

    public function login(LoginUserRequest $loginUserRequest)
    {

        try {

        /** @var  array<string,string> */
        $validatedData = $loginUserRequest->validated();

        $validatedData['mobile'] = phone($validatedData['mobile'], 'SY');

        /** @var LoginData */
        $loginData = LoginData::from($validatedData);

        /** @var array */
        $result = (new LoginAction()) ->execute($loginData);

        return $this->okResponse($result,trans('response.success'));

        } catch (\App\Exceptions\InvalidLoginException $exception) {
            return $this->unauthorizedResponse(trans('response.invalid_password'));
        } catch (ThrottleRequestsException $exception)
        {
            return $this->failedResponse(trans('response.throttle', ['seconds' => 60]), Response::HTTP_TOO_MANY_REQUESTS);
        }

    }

    public function checkMobile(CheckMobileRequest $checkMobileRequest)
    {
        return $this->okResponse();
    }

    public function register(RegisterUserRequest $registerUserRequest)
    {
        $userData = UserData::from($registerUserRequest->validated());

        return $this->okResponse(app(RegisterUserAction::class)->execute($userData));
    }

    public function getUserData()
    {
        /** @var User */
        $user = Auth::user();

        $user->notify(new WelcomeNotification());

        // Requirement 3: sliders + the 10 home products are the same for every
        // user, so they come from the Redis catalog cache (and their images are
        // loaded with the list, not one query per row).
        $home = app(CatalogCache::class)->remember(
            'home',
            (int) config('perf.cache.ttl.home'),
            function () {
                /** @var Slider */
                $sliders = Slider::query()
                    ->when(config('perf.eager_loading'), fn ($query) => $query->with('media'))
                    ->get();

                /** @var Product */
                $products = Product::query()
                    ->when(config('perf.eager_loading'), fn ($query) => $query->with('media'))
                    ->where('is_active', true)
                    ->limit(10)
                    ->get();

                return [
                    'sliders'  => CatalogCache::plain(SliderResource::collection($sliders)),
                    'products' => CatalogCache::plain(ProductResource::collection($products)),
                ];
            }
        );

        // Per-user data is NEVER cached.
        /** @var Order */
        // Same meaning as "status NOT IN (canceled, success)" but written as an IN list so MySQL can
        // use the (user_id, status) index (measured 15 ms -> 0.1 ms for a user with 15 000 orders).
        $openStatuses = array_values(array_diff(OrderStatus::toArray(), [OrderStatus::CANCELED, OrderStatus::SUCCESS]));
        $current_order = $user->myOrders()->whereIn('status', $openStatuses)->first();

        return $this->okResponse([
            'user'                  => new UserResource($user),
            'has_new_notification'  => $user->unreadNotifications()->count(),
            'sliders'               => $home['sliders'],
            'current_order'         => $current_order ? OrderResource::make($current_order) : null,
            'products'              => $home['products']
        ]);
    }

    public function getDriverData()
    {
        /** @var User */
        $user = Auth::user();

        $orders = $user->driverOrders()->orderBy('created_at','desc')->paginate(10);
        return $this->okResponse([
            'user' => UserResource::make($user),
            'data' => OrderResource::collection($orders->items()),
            'paginator' => $this->formatPaginationObject($orders)
        ]);
    }


    public function getUserNotifications()
    {
        /** @var User */
        $user = Auth::user();

        /** @var LengthAwarePaginator */
        $notifications = $user->notifications()->paginate(10);
        $notifications->toQuery()->update([
            'read_at' => Carbon::now()
        ]);
        $notifications->fresh();
        return $this->okResponse([
            'data' => NotificationResource::collection($notifications->items()),
            'paginator' => $this->formatPaginationObject($notifications)
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request) {

        /** @var UserData */
        $userData = UserData::from($request->validated());
        /** @var array */
        $result = app(UpdateUserProfileAction::class)->execute($userData);
        return $this->okResponse($result);
    }

    public function logout()
    {
        /** @var User */
        $user = Auth::user();

         /** @var \Laravel\Sanctum\Token|null */
        $token = $user->tokens();
        if ($token) {
            $token->delete();
        }

        return $this->okResponse([], trans('response.logout_successful'));

    }


}
