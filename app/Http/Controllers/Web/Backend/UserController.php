<?php

namespace App\Http\Controllers\Web\Backend;

use Illuminate\View\View;
use Illuminate\Http\{JsonResponse, RedirectResponse, Request};
use Illuminate\Support\Facades\{DB, Hash, Storage, Validator};
use App\Models\{User, UserDetails};
use App\Http\Controllers\Controller;
use Yajra\DataTables\DataTables;

class UserController extends Controller
{
    /**
     * Display a listing of all users.
     *
     * @param Request $request
     * @return JsonResponse|View
     */
    public function index(Request $request): JsonResponse | View
    {

        if ($request->ajax()) {
            $data = User::latest()->get();

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('avatar', function ($data) {
                    $defaultImage = asset('frontend/default-avatar-profile.jpg');
                    $url = $data->avatar_url ?: $defaultImage;

                    return '<img src="' . $url . '" alt="Avatar" width="50" height="50" style="object-fit:cover; border-radius:50%;">';
                })
                ->addColumn('subscription_tier', function ($data) {
                    $tier = $data->subscription_tier ?? 'tier_1';
                    $badges = [
                        'tier_1' => '<span class="badge bg-secondary">Tier 1</span>',
                        'tier_2' => '<span class="badge bg-primary">Tier 2</span>',
                        'tier_3' => '<span class="badge bg-warning text-dark">Tier 3</span>',
                    ];

                    return $badges[$tier] ?? $badges['tier_1'];
                })
                ->addColumn('action', function ($data) {
                    return '<div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                    <a href="' . route('user.edit', ['id' => $data->id]) . '" type="button" class="btn btn-primary fs-14 text-white edit-icn" title="Edit">
                                        <i class="fe fe-edit"></i>
                                    </a>
                                    <a href="#" type="button" onclick="showDeleteConfirm(' . $data->id . ')" class="btn btn-danger fs-14 text-white delete-icn" title="Delete">
                                        <i class="fe fe-trash"></i>
                                    </a>
                                </div>';
                })
                ->rawColumns(['avatar', 'subscription_tier', 'action'])
                ->make(true);
        }
        return view('backend.layouts.user.index');
    }

    public function show($id)
    {
        $data = User::findOrFail($id);
        return view('backend.layouts.user.view', compact('data'));
    }


    public function create()
    {
        return view('backend.layouts.user.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:users,email',
            'phone' => 'nullable|max:20',
            'dob' => 'nullable|date',
            'password' => 'required|string',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'role' => 'required|in:User,Admin',
            'is_subscribed'      => 'nullable|boolean',
            'subscription_tier'  => 'nullable|in:tier_1,tier_2,tier_3',
        ]);


        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        DB::beginTransaction();

        try {
            // Handle avatar upload
            $avatarPath = null;
            if ($request->hasFile('avatar')) {
                $avatar = $request->file('avatar');
                $avatarName = time() . '_avatar_' . uniqid() . '.' . $avatar->getClientOriginalExtension();
                $avatarPath = $avatar->storeAs('uploads/avatar', $avatarName, 'public');
            }

            // Determine subscription_tier
            $subscriptionTier = $request->input('subscription_tier', 'tier_1');

            // Create user
            $data = new User();
            $data->name = $request->name;
            $data->email = $request->email;
            $data->email_verified_at = now();
            $data->password = Hash::make($request->password);
            $data->dob = $request->dob ?? NULL;
            $data->phone = $request->phone ?? NULL;
            $data->role = $request->role;
            $data->is_subscribed = $subscriptionTier !== 'tier_1';
            $data->subscription_tier = $subscriptionTier;
            $data->avatar = $avatarPath;
            $data->save();


            DB::commit();
            return redirect()->route('user.index')->with('t-success', 'User created successfully');
        } catch (\Exception $exception) {
            DB::rollBack(); // rollback on any error
            return redirect()->route('user.index')->with('t-error', 'User creation failed: ' . $exception->getMessage());
        }
    }

    public function edit(int $id): View
    {
        $data = User::findOrFail($id);
        return view('backend.layouts.user.edit', compact('data'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        try {
            // Find the user
            $user = User::findOrFail($id);

            // Validate request
            $validator = Validator::make($request->all(), [
                'name' => 'nullable|string|max:100',
                'email' => 'nullable|string|email|unique:users,email,' . $id,
                'phone'   => 'required|max:20',
                'password' => 'nullable|string',
                'dob' => 'nullable|string|max:100',
                'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'role'   => 'required|in:User,Admin',
                'is_subscribed'      => 'nullable|boolean',
                'subscription_tier'  => 'nullable|in:tier_1,tier_2,tier_3',
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $avatarPath = $user->avatar;

            if ($request->hasFile('avatar')) {
                // Delete old avatar if exists
                if ($avatarPath && Storage::disk('public')->exists($avatarPath)) {
                    Storage::disk('public')->delete($avatarPath);
                }

                $avatar = $request->file('avatar');
                $avatarName = time() . '_avatar_' . uniqid() . '.' . $avatar->getClientOriginalExtension();
                $avatarPath = $avatar->storeAs('uploads/avatar', $avatarName, 'public');
            }

            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }
            $user->dob = $request->dob ?? $user->dob;
            $user->role   = $request->role;

            // Determine subscription_tier
            $subscriptionTier = $request->input('subscription_tier', 'tier_1');
            $user->is_subscribed = $subscriptionTier !== 'tier_1';
            $user->subscription_tier = $subscriptionTier;

            if ($request->hasFile('avatar')) {
                $user->avatar = $avatarPath;
            }
            $user->update();


            return redirect()->route('user.index')->with('t-success', 'User info Updated Successfully.');
        } catch (\Exception $exception) {
            return redirect()->route('user.index')->with('t-error', 'User info failed to update');
        }
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->delete();
        return response()->json([
            't-success' => true,
            'message'   => 'Deleted successfully.',
        ]);
    }
}
