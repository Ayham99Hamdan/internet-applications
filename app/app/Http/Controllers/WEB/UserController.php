<?php

namespace App\Http\Controllers\WEB;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index() {
        return view('user.index');
    }

    public function data(Request $request)
    {
                // Extract pagination and sorting information from the nested structure
        $currentPage = $request->input('pagination.page', 1);
        $perPage = $request->input('pagination.perpage', 10); // Set a default page size if not provided
        $sortField = $request->input('sort.field', 'id'); // Set a default sorting field
        $sortOrder = $request->input('sort.sort', 'asc');

        // Requirement 3 (N+1): UserResource prints each user's role.
        $userQuery = User::query()->when(config('perf.eager_loading'), fn ($query) => $query->with('roles'));

        // Apply sorting based on the request
        if ($sortField && $sortOrder) {
            $userQuery->orderBy('id', $sortOrder);
        }

        // Get the paginated results
        $users = $userQuery->paginate($perPage, ['*'], 'page', $currentPage);

        // Transform the paginated results into a resource collection
        $data = UserResource::collection($users);

         // Calculate the actual total pages based on total and perpage
        $totalPages = ceil($users->total() / $perPage);

        // Return the paginated response
        return response()->json([
            'meta' => [
                'page' => $users->currentPage(),
                'pages' => $totalPages,
                'perpage' => $perPage,
                'total' => $users->total(),
                'sort' => $sortOrder,
                'field' => $sortField
            ],
            'data' => $data
        ]);
    }

}
