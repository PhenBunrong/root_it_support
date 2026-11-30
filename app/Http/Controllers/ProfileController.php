<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function index() {
        $profile = collect([Auth::user()]);

        return view('frontEnd.profile.index', compact('profile'));
    }

    public function updateAccount(Request $request) {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'lname' => 'required|string|max:255',
            'phone' => 'required|string|max:32',
            'email' => 'required|email|max:255|unique:users,email,' . Auth::id(),
        ]);
        Auth::user()->fill($request->only(['name', 'lname', 'phone', 'email']))->save();
        return back()->with('msg', 'Your address has been update');
    }

    public function orders(){
        $user_id = Auth::user()->id;
        $orders = DB::table('order__items')
            ->leftJoin('products', 'products.id', '=' , 'order__items.product_id')
            ->leftJoin('orders', 'orders.id', '=', 'order__items.order_id')
            ->where('orders.user_id', '=', $user_id)->paginate(20);

        return view('frontEnd.profile.orders', compact('orders'));
    }

    public function address() {
         $address = collect([Auth::user()]);

         return view('frontEnd.profile.address', compact('address'));   
    }


    public function updateAddress(Request $request) {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'lname' => 'required|string|max:255',
            'phone' => 'required|string|max:32',
            'address1' => 'required|string|max:255',
            'address2' => 'nullable|string|max:255',
            'city' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'pincode' => 'nullable|string|max:32',
        ]);
        Auth::user()->fill($request->only(['name', 'lname', 'phone', 'address1', 'address2', 'city', 'state', 'country', 'pincode']))->save();
        return back()->with('msg', 'Your address has been update');
    }

    public function password() {
        return view('frontEnd.profile.updatePassword');
    }

    public function updatePassword(Request $request) {
        $this->validate($request, [
            'oldPassword' => 'required|string',
            'newPassword' => 'required|string|min:8|confirmed',
        ]);
        $oldPassword = $request->input('oldPassword');
        $newPassword = $request->input('newPassword');

        if(!Hash::check($oldPassword, Auth::user()->password)) {
            return back()->with('msg', 'The specified password does not match to database password');
        }else{
            $request->user()->fill(['password'=>Hash::make($newPassword)])->save(); //update password to user table
            return back()->with('msg', 'Password has been updated');
        }
    }
}
