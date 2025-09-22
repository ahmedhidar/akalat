<?php

namespace App\Http\Controllers;
use App\Mail\Websitemail;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Review;
use App\Models\Client;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AdminController extends Controller
{
    public function AdminLogin()
    {
        return view('admin.login');
    }
    public function AdminDashboard()
    {
        // KPI cards
        $totalRevenue = (float) Order::where('status', 'deliverd')->sum('total_amount');
        $ordersCount = (int) Order::count();
        $productsCount = (int) Product::count();
        $usersCount = (int) User::count();

        // Revenue last 12 months for mini charts
        $months = collect(range(0, 11))->map(function ($i) {
            return now()->startOfMonth()->subMonths(11 - $i);
        });

        $monthlyRevenue = $months->map(function ($month) {
            return (float) Order::where('status', 'deliverd')
                ->whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->sum('total_amount');
        });

        $monthlyOrders = $months->map(function ($month) {
            return (int) Order::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->count();
        });

        // Today vs last week revenue delta
        $todayRevenue = (float) Order::where('status', 'deliverd')
            ->whereDate('created_at', now()->toDateString())
            ->sum('total_amount');
        $lastWeekRevenue = (float) Order::where('status', 'deliverd')
            ->whereBetween('created_at', [now()->copy()->subWeek()->startOfDay(), now()->copy()->subWeek()->endOfDay()])
            ->sum('total_amount');

        // Invested overview percent: deliverd vs total order amounts as a simple utilization ratio
        $totalOrderAmount = (float) Order::sum('total_amount');
        $investedPercent = $totalOrderAmount > 0 ? round(($totalRevenue / max($totalOrderAmount, 1)) * 100, 2) : 0;

        // Top restaurants (clients) by sales for pie distribution
        $topRestaurantsRaw = DB::table('order_items')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('clients', function($join){
                $join->on('order_items.client_id', '=', 'clients.id');
            })
            ->select(
                DB::raw('COALESCE(order_items.client_id, products.client_id) as client_id'),
                DB::raw('SUM(order_items.price * order_items.qty) as total')
            )
            ->groupBy('client_id')
            ->orderByDesc('total')
            ->limit(3)
            ->get();

        $topRestaurants = [];
        foreach ($topRestaurantsRaw as $row) {
            if (!$row->client_id) { continue; }
            $client = Client::find($row->client_id);
            $topRestaurants[] = [
                'name' => $client?->name ?? 'Restaurant '.$row->client_id,
                'total' => (float) $row->total,
            ];
        }

        $walletDistribution = [];
        $walletLabels = [];
        $sumTop = array_sum(array_map(fn($r) => $r['total'], $topRestaurants)) ?: 0;
        foreach ($topRestaurants as $r) {
            $walletLabels[] = $r['name'];
            $walletDistribution[] = $sumTop > 0 ? round(($r['total'] / $sumTop) * 100, 2) : 0;
        }
        while (count($walletDistribution) < 3) { $walletDistribution[] = 0; $walletLabels[] = 'N/A'; }

        // 30-day fulfillment rate (delivered / total orders in last 30 days)
        $since = now()->subDays(30);
        $total30 = (int) Order::where('created_at', '>=', $since)->count();
        $delivered30 = (int) Order::where('created_at', '>=', $since)->where('status', 'deliverd')->count();
        $fulfillmentPercent30 = $total30 > 0 ? round(($delivered30 / max($total30,1)) * 100, 2) : 0;

        // Latest approved reviews for carousel
        $latestReviews = Review::with(['client:id,name', 'user:id,name'])
            ->where('status', '1')
            ->latest()
            ->take(5)
            ->get();

        return view('admin.index', [
            'kpis' => [
                'totalRevenue' => $totalRevenue,
                'ordersCount' => $ordersCount,
                'productsCount' => $productsCount,
                'usersCount' => $usersCount,
                'todayRevenue' => $todayRevenue,
                'lastWeekRevenue' => $lastWeekRevenue,
                'totalOrderAmount' => $totalOrderAmount,
            ],
            'series' => [
                'monthlyRevenue' => $monthlyRevenue->values(),
                'monthlyOrders' => $monthlyOrders->values(),
                'walletDistribution' => $walletDistribution,
                'walletLabels' => $walletLabels,
                'investedPercent' => $fulfillmentPercent30,
                'monthsLabels' => $months->map(fn($m) => $m->format('M'))->values(),
            ],
            'aux' => [
                'delivered30' => $delivered30,
                'total30' => $total30,
            ],
            'latestReviews' => $latestReviews,
        ]);
    }
    public function AdminLoginSubmit(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:3|max:30',
        ]);

        $credentials = $request->only('email', 'password');
        if (auth()->guard('admin')->attempt($credentials)) {
            return redirect()->route('admin.dashboard')->with('success', 'Admin Logged in Successfully');
        } else {
            return back()->withErrors(['error' => 'Invalid Credentials']);
        }
    }

    public function AdminLogout(Request $request)
    {
        auth()->guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Admin Logged out Successfully');
    }

    //forget password
    public function AdminForgetPassword()
    {
        return view('admin.forget_password');
    }
    public function AdminPasswordSubmit(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        // Here you would typically handle the password reset logic,
        $admin_data = Admin::where('email', $request->email)->first();
        if (!$admin_data) {
            return back()->with(['error' => 'Email not found']);
        }
        // such as sending a password reset email to the admin.
        $token = hash('sha256',time()); // Generate a unique token for password reset
        $admin_data->token = $token;
        $admin_data->update();
        $resetLink = url('/admin/reset_password/' . $token . '/' . $request->email);
        $subject = "Password Reset Request";
        $message = "Click the following link to reset your password: <a href='" . $resetLink . "'>Reset Password</a>";
        Mail::to($request->email)->send(new Websitemail($subject, $message));
        return back()->with('success', 'Password reset link has been sent to your email.');
    }
    public function AdminResetPassword($token, $email)
    {
        $admin_data = Admin::where(['email' => $email, 'token' => $token])->first();
        if (!$admin_data) {
            return redirect()->route('admin.login')->with(['error' => 'Invalid token or email']);
        }
        return view('admin.reset_password', compact('token', 'email'));
    }
    public function AdminResetPasswordSubmit(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required',
            'password' => 'required|min:3|max:30|confirmed',
        ]);

        $admin_data = Admin::where(['email' => $request->email, 'token' => $request->token])->first();
        if (!$admin_data) {
            return redirect()->route('admin.login')->with(['error' => 'Invalid token or email']);
        }
        $admin_data->password = bcrypt($request->password);
        $admin_data->token = null; // Clear the token after successful password reset
        $admin_data->update();
        return redirect()->route('admin.login')->with('success', 'Password has been reset successfully. You can now log in with your new password.');
    }

    public function AdminProfile(){
        $id = Auth::guard('admin')->id();
        $profileData = Admin::find($id);
        return view('admin.admin_profile',compact('profileData'));
     }

      public function AdminProfileStore(Request $request){
        $id = Auth::guard('admin')->id();
        $data = Admin::find($id);

        $data->name = $request->name;
        $data->email = $request->email;
        $data->phone = $request->phone;
        $data->address = $request->address; 

        $oldPhotoPath = $data->photo;

        if ($request->hasFile('photo')) {
           $file = $request->file('photo');
           $filename = time().'.'.$file->getClientOriginalExtension();
           $file->move(public_path('upload/admin_images'),$filename);
           $data->photo = $filename;

           if ($oldPhotoPath && $oldPhotoPath !== $filename) {
             $this->deleteOldImage($oldPhotoPath);
           }

        }
        $data->save();
          $notification = array(
            'message' => 'Profile Updated Successfully',
            'alert-type' => 'success'
        );
        
        return redirect()->back()->with($notification);
    }
     // End Method 
     private function deleteOldImage(string $oldPhotoPath): void {
        $fullPath = public_path('upload/admin_images/'.$oldPhotoPath);
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
     }

       public function AdminChangePassword(){
        $id = Auth::guard('admin')->id();
        $profileData = Admin::find($id);
        return view('admin.admin_change_Password',compact('profileData'));
     }

      public function AdminPasswordUpdate(Request $request){
        $admin = Auth::guard('admin')->user();
        $request->validate([
            'old_password' => 'required',
            'new_password' => 'required|confirmed'
        ]);

        if (!Hash::check($request->old_password,$admin->password)) {
            $notification = array(
                'message' => 'Old Password Does not Match!',
                'alert-type' => 'error'
            );
            return back()->with($notification);
        }
        /// Update the new password 
        Admin::whereId($admin->id)->update([
            'password' => bcrypt($request->new_password)
        ]);

                $notification = array(
                'message' => 'Password Change Successfully',
                'alert-type' => 'success'
            );
            return back()->with($notification);
     }
}
