<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash; 
use App\Models\Client;
use App\Models\City;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    public function ClientLogin(){
        return view('client.client_login');
   }
   // End Method 

   public function ClientRegister(){
    return view('client.client_register');
}
// End Method 

    public function ClientRegisterSubmit(Request $request){
        $request->validate([
            'name' => ['required','string','max:200'],
            'email' => ['required','string','unique:clients']
        ]);

        Client::insert([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'password' => Hash::make($request->password),
            'role' => 'client',
            'status' => '0', 
        ]);

        $notification = array(
            'message' => 'Client Register Successfully',
            'alert-type' => 'success'
        );
        return redirect()->route('client.login')->with($notification);

    }
    // End Method 

    public function ClientLoginSubmit(Request $request){
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);
        $check = $request->all();
        $data = [
            'email' => $check['email'],
            'password' => $check['password'],
        ];
        if (Auth::guard('client')->attempt($data)) {
            return redirect()->route('client.dashboard')->with('success','Login Successfully');
        }else{
            return redirect()->route('client.login')->with('error','Invalid Creadentials');
        }

    }
// End Method 

    public function ClientDashboard(){
        $clientId = Auth::guard('client')->id();

        // Totals scoped to this restaurant
        $productsCount = (int) Product::where('client_id', $clientId)->count();

        $ordersForClient = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->where(function($q) use ($clientId){
                $q->where('order_items.client_id', $clientId)
                  ->orWhere('products.client_id', $clientId);
            });

        $totalRevenue = (float) (clone $ordersForClient)
            ->where('orders.status', 'deliverd')
            ->select(DB::raw('SUM(order_items.price * order_items.qty) as total'))
            ->value('total') ?? 0.0;

        $ordersCount = (int) (clone $ordersForClient)
            ->distinct('order_items.order_id')
            ->count('order_items.order_id');

        // Monthly revenue and orders for last 12 months
        $months = collect(range(0, 11))->map(function ($i) {
            return now()->startOfMonth()->subMonths(11 - $i);
        });

        $monthlyRevenue = $months->map(function ($month) use ($ordersForClient) {
            return (float) (clone $ordersForClient)
                ->whereYear('orders.created_at', $month->year)
                ->whereMonth('orders.created_at', $month->month)
                ->where('orders.status', 'deliverd')
                ->select(DB::raw('SUM(order_items.price * order_items.qty) as total'))
                ->value('total') ?? 0.0;
        });

        $monthlyOrders = $months->map(function ($month) use ($ordersForClient) {
            return (int) (clone $ordersForClient)
                ->whereYear('orders.created_at', $month->year)
                ->whereMonth('orders.created_at', $month->month)
                ->distinct('order_items.order_id')
                ->count('order_items.order_id');
        });

        // Today vs last week revenue delta
        $todayRevenue = (float) (clone $ordersForClient)
            ->whereDate('orders.created_at', now()->toDateString())
            ->where('orders.status', 'deliverd')
            ->select(DB::raw('SUM(order_items.price * order_items.qty) as total'))
            ->value('total') ?? 0.0;

        $lastWeekRevenue = (float) (clone $ordersForClient)
            ->whereBetween('orders.created_at', [now()->copy()->subWeek()->startOfDay(), now()->copy()->subWeek()->endOfDay()])
            ->where('orders.status', 'deliverd')
            ->select(DB::raw('SUM(order_items.price * order_items.qty) as total'))
            ->value('total') ?? 0.0;

        // Fulfillment percent last 30 days for this client
        $since = now()->subDays(30);
        $total30 = (int) (clone $ordersForClient)->where('orders.created_at', '>=', $since)->distinct('order_items.order_id')->count('order_items.order_id');
        $delivered30 = (int) (clone $ordersForClient)->where('orders.created_at', '>=', $since)->where('orders.status', 'deliverd')->distinct('order_items.order_id')->count('order_items.order_id');
        $fulfillmentPercent30 = $total30 > 0 ? round(($delivered30 / max($total30,1)) * 100, 2) : 0;

        // Top 3 products by sales for this client
        $topProducts = (clone $ordersForClient)
            ->select('order_items.product_id', DB::raw('SUM(order_items.price * order_items.qty) as total'))
            ->groupBy('order_items.product_id')
            ->orderByDesc('total')
            ->limit(3)
            ->get();

        $labels = [];
        $dist = [];
        $sumTop = array_sum($topProducts->pluck('total')->map(fn($v)=>(float)$v)->toArray()) ?: 0;
        foreach ($topProducts as $p) {
            $prod = Product::find($p->product_id);
            $labels[] = $prod?->name ?? ('Product '.$p->product_id);
            $dist[] = $sumTop > 0 ? round(((float)$p->total / $sumTop) * 100, 2) : 0;
        }
        while (count($labels) < 3) { $labels[] = 'N/A'; $dist[] = 0; }

        // Latest approved reviews for this client
        $latestReviews = Review::with(['client:id,name', 'user:id,name'])
            ->where('client_id', $clientId)
            ->where('status', '1')
            ->latest()
            ->take(5)
            ->get();

        return view('client.index', [
            'kpis' => [
                'totalRevenue' => $totalRevenue,
                'ordersCount' => $ordersCount,
                'productsCount' => $productsCount,
                'todayRevenue' => $todayRevenue,
                'lastWeekRevenue' => $lastWeekRevenue,
            ],
            'series' => [
                'monthlyRevenue' => $monthlyRevenue->values(),
                'monthlyOrders' => $monthlyOrders->values(),
                'walletDistribution' => $dist,
                'walletLabels' => $labels,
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
    // End Method 

    public function ClientLogout(){
        Auth::guard('client')->logout();
        return redirect()->route('client.login')->with('success','Logout Success');
    }
    // End Method 

    public function ClientProfile(){
        $city = City::latest()->get();
        $id = Auth::guard('client')->id();
        $profileData = Client::find($id);
        return view('client.client_profile',compact('profileData','city'));
     }
      // End Method 
 
      public function ClientProfileStore(Request $request){
        $id = Auth::guard('client')->id();
        $data = Client::find($id);

        $data->name = $request->name;
        $data->email = $request->email;
        $data->phone = $request->phone;
        $data->address = $request->address;
        // $data->city_id = $request->city_id;
        $data->shop_info = $request->shop_info; 

        $oldPhotoPath = $data->photo;

        if ($request->hasFile('photo')) {
           $file = $request->file('photo');
           $filename = time().'.'.$file->getClientOriginalExtension();
           $file->move(public_path('upload/client_images'),$filename);
           $data->photo = $filename;

           if ($oldPhotoPath && $oldPhotoPath !== $filename) {
             $this->deleteOldImage($oldPhotoPath);
           }

        }

        if ($request->hasFile('cover_photo')) {
            $file1 = $request->file('cover_photo');
            $filename1 = time().'.'.$file1->getClientOriginalExtension();
            $file1->move(public_path('upload/client_images'),$filename1);
            $data->cover_photo = $filename1; 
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
        $fullPath = public_path('upload/client_images/'.$oldPhotoPath);
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
     }
     // End Private Method 

     public function ClientChangePassword(){
        $id = Auth::guard('client')->id();
        $profileData = Client::find($id);
        return view('client.client_change_Password',compact('profileData'));
     }
      // End Method 

      public function ClientPasswordUpdate(Request $request){
        $client = Auth::guard('client')->user();
        $request->validate([
            'old_password' => 'required',
            'new_password' => 'required|confirmed'
        ]);
 
        if (!Hash::check($request->old_password,$client->password)) {
            $notification = array(
                'message' => 'Old Password Does not Match!',
                'alert-type' => 'error'
            );
            return back()->with($notification);
        }
        /// Update the new password 
        Client::whereId($client->id)->update([
            'password' => Hash::make($request->new_password)
        ]);

                $notification = array(
                'message' => 'Password Change Successfully',
                'alert-type' => 'success'
            );
            return back()->with($notification);
     }
      // End Method 


}