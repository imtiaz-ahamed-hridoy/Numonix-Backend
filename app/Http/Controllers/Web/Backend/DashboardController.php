<?php

namespace App\Http\Controllers\Web\Backend;

use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use App\Models\{Activity, EmailLog, Enquiry, Faq, Plan, Product, Review, Store, Subscription, User};
use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    /**
     * Display the dashboard page.
     *
     * @return View
     */


    public function index(): View
    {
        if (Auth::check() && (Auth::user()->role === 'Admin' || Auth::user()->role === 'Support')) {

            $admins = User::where('role', 'Admin')->count();
            $users = User::where('role', '!=', 'Admin')->count();
            $email = EmailLog::where('status', 'success')->count();
            $faq = Faq::where('status', 'Active')->count();

            //dd(Auth::user());
            return view('backend.layouts.dashboard.index',
             compact('admins', 'users', 'email', 'faq'));
        }else{
            return view('auth.layouts.login');
        }
    }
}
