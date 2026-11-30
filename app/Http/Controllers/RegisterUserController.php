<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\User;

use Illuminate\Support\Facades\Auth;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use App\userActivityLog;


class RegisterUserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('id','desc')->get();
        return view('backEnd.users.index')->with('users', $users);
    }

    public function activity(){
        $activity = userActivityLog::all();
        return view('backEnd.users.activity_log')->with('activity', $activity);
    }

    public function edit($id)
    {
        $user_roles = User::find($id);
        return view('backEnd.users.edit')->with('user_roles', $user_roles);
    }
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $request->validate([
            'name' => 'required|string|max:255', 'lname' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $id,
            'phone' => 'nullable|string|max:32|unique:users,phone,' . $id,
            'role_as' => 'nullable|in:admin,vendor,userPost,user',
            'address1' => 'nullable|string|max:255', 'address2' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255', 'state' => 'nullable|string|max:255',
            'pincode' => 'nullable|string|max:32', 'country' => 'nullable|string|max:255',
            'avatar' => 'nullable|image|max:2048',
        ]);

        if ($request->filled('old_password') || $request->filled('password') || $request->filled('password_confirmation')) {
            $request->validate(['old_password' => 'required|string', 'password' => 'required|string|min:8|confirmed']);
            if(Hash::check($request->old_password, $user->password)){
                $user->password = Hash::make($request->password);
            }else{
                return redirect()->back()->withErrors(['old_password' => 'The current password is incorrect.'])->withInput();
            }
        }


        $user->name = $request->name;
        $user->lname = $request->lname;
        $user->phone = $request->phone;
        $user->address1 = $request->address1;
        $user->address2 = $request->address2;
        $user->city = $request->city;
        $user->state = $request->state;
        $user->pincode = $request->pincode;
        $user->country = $request->country;
        $user->role_as = $request->role_as;
        $user->email = $request->email;
        $user->updated_at = Carbon::now()->toDateTimeString();

        if($request->hasFile('avatar')){
            // Delete old image
            $pathImage = public_path('uploads/avatars/'.basename((string) $user->avatar));
            if($user->avatar && $user->avatar !== 'avatar.png' && File::exists($pathImage))
            {
                File::delete($pathImage);
            }
 
            // Store image
            $file = $request->file('avatar');
            $filename = $file->hashName();
            $file->move(public_path('uploads/avatars'), $filename);
            
            // Save to Datebase
            $user->avatar = $filename;
         }
        
        $td = Carbon::now();
        $todayDate = $td->toDayDateTimeString();


        $activityLog = [
            'user_name' => $user->name,
            'user_lname' =>  $user->lname,
            'email' => $user->email,
            'role_as' => $user->role_as,
            'modify_user' => 'Update Email',
            'date_time' => $todayDate,
        ];

        DB::table('user_activity_logs')->insert($activityLog);
        $user->save();
        return redirect()->back()->with('success', 'Role is Updated.');
    }

    public function userCreate()
    {
        return view('backEnd.users.create');
    }

    public function userStore(Request $request)
    {
        $this->validate($request,[
            'name' => ['required', 'string', 'max:255'],
            'lname' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'role_as' => ['required', 'in:admin,vendor,userPost,user'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        $filename = 'avatar.png';
        if($request->hasFile('avatar'))
        {
            $file = $request->file('avatar');
            $filename = $file->hashName();
            $file->move(public_path('uploads/avatars'), $filename);
        }

        $user = new User();
        $user->name = $request->name;
        $user->lname = $request->lname;
        $user->phone = $request->phone;
        $user->address1 = $request->address1;
        $user->city = $request->city;
        $user->state = $request->state;
        $user->pincode = $request->pincode;
        $user->country = $request->country;
        $user->role_as = $request->role_as;
        $user->avatar = $filename;
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        $user->created_at = Carbon::now()->toDateTimeString();
        $user->save();

        $td = Carbon::now();
        $todayDate = $td->toDayDateTimeString();

        $activityLog = [
            'user_name' => $user->name,
            'user_lname' =>  $user->lname,
            'email' => $user->email,
            'role_as' => $user->role_as,
            'modify_user' => 'Register Email',
            'date_time' => $todayDate,
        ];

        DB::table('user_activity_logs')->insert($activityLog);
        return redirect()->back()->with('success', 'Register User is Success.');
    }  


    public function destroy(Request $request, $id)
    {
        $target = User::findOrFail($id);
        if ((int) $target->id === (int) Auth::id()) {
            return redirect()->back()->with('error', 'You cannot delete your own account while signed in.');
        }
        if ($target->role_as === 'admin' && User::where('role_as', 'admin')->count() <= 1) {
            return redirect()->back()->with('error', 'The last administrator cannot be deleted.');
        }

        $actor = Auth::user();

        $td = Carbon::now();
        $todayDate = $td->toDayDateTimeString();

        $activityLog = [
            'user_name' => $actor->name,
            'user_lname' => $actor->lname,
            'email' => $actor->email,
            'role_as' => $actor->role_as,
            'modify_user' => 'delete',
            'date_time' => $todayDate,
        ];

       /*  return dd($activityLog); */
        DB::table('user_activity_logs')->insert($activityLog);

        $target->delete();
        
        return redirect()->back()->with('error', 'User Deleted Successfully');
    }


    public function userChart(){
        return view('backEnd.dashboard.index');
    }

    public function profile($id){
        $profile = User::find($id);
        return view('backEnd.users.profile')->with('profile', $profile);
    }

    public function profileEdite($id){
        $profile = User::find($id);
        
        return view('backEnd.users.profileEdit')->with('profile', $profile);
    }

    public function profileUpdate(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $request->validate([
            'first_name' => 'required|string|max:255', 'last_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:32', 'address1' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255', 'state' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255', 'pincode' => 'nullable|string|max:32',
            'avatar' => 'nullable|image|max:2048',
        ]);

        $user->name = $request->first_name;
        $user->lname = $request->last_name;
        $user->address1 = $request->address1;
        $user->phone = $request->phone;
        $user->city = $request->city;
        $user->state = $request->state;
        $user->country = $request->country;
        $user->pincode = $request->pincode;


        $name = $request->first_name;
        $lname = $request->last_name;
        $email = $request->email;
        $role_as = $request->role_as;
        $isban = $request->isban;

        $td = Carbon::now();
        $todayDate = $td->toDayDateTimeString();


        $activityLog = [
            'user_name' => $name,
            'user_lname' => $lname,
            'email' => $email,
            'role_as' => null,
            'modify_user' => 'update',
            'date_time' => $todayDate,
        ];

        DB::table('user_activity_logs')->insert($activityLog);


    if($request->hasFile('avatar')){
        // Delete old avatar
       $pathImage = public_path('uploads/avatars/'.basename((string) $user->avatar));
       if($user->avatar && $user->avatar !== 'avatar.png' && File::exists($pathImage))
       {
           File::delete($pathImage);
       }

       // Store avatar
       $file = $request->file('avatar');
       $filename = $file->hashName();
       $file->move(public_path('uploads/avatars'), $filename);
       
       // Save to Datebase
       $user->avatar = $filename;
    }

    if(!$user->save()){
        return redirect()->back()->with('error', 'Sorry, there\' a problem while updating promotions.');
    }
    return redirect()->back()->with('success', 'User is Updated.');
  }

  public function updateRole(Request $request){
        $data = $request->validate([
            'userID' => 'required|integer|exists:users,id',
            'role_val' => 'required|in:admin,vendor,userPost,user',
        ]);
        $target = User::findOrFail($data['userID']);
        if ($target->role_as === 'admin' && $data['role_val'] !== 'admin' && User::where('role_as', 'admin')->count() <= 1) {
            return response()->json(['status' => 'The last administrator cannot be demoted.'], 422);
        }
        $target->role_as = $data['role_val'];
        $target->save();
        return response()->json(['status' => 'Role updated.']);
  }

  
    public function updateBan(Request $request,$id=null){
        $data = $request->validate(['id' => 'required|integer|exists:users,id', 'isban' => 'required|in:0,1']);
        if ((int) $data['id'] === (int) Auth::id() && $data['isban'] === '1') {
            return redirect()->back()->with('error', 'You cannot ban your own account.');
        }
        User::where('id',$data['id'])->update(['isban'=>$data['isban']]);
        return redirect()->back()->with('success','User Ban updated successfully!');
    }

    public function destroyActivity(Request $request, $id)
    {
        $activityLog = userActivityLog::find($id);
        $activityLog->delete();
        
        return redirect()->back()->with('error', 'ActivityLog Deleted Successfully');
    }

    public function customerindex(){
        $customer = User::all();

        return view('backEnd.customer.index')->with('customer', $customer);

    }
  
}
