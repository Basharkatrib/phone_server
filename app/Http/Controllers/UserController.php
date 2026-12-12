<?php

namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public const VIP_SUBSCRIPTION_PRICE = 99;

    public function register(Request $request)
    {
        // 1. التحقق من البيانات القادمة من React
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // 2. إنشاء المستخدم في قاعدة البيانات كمستخدم عادي دائماً
        $user = User::create([
            'name'        => $request->name,
            'email'       => $request->email,
            'password'    => Hash::make($request->password),
            'isAdmin'     => false,
            'is_vip'      => false,
            'userBalance' => 10000,
        ]);

        // 3. توليد التوكن فوراً للمستخدم الجديد باستخدام Sanctum
        $token = $user->createToken('auth_token')->plainTextToken;

        // 4. إرجاع الرد بصيغة JSON نظيفة ومفهومة للـ React
        return response()->json([
            'status'  => 'success',
            'message' => 'تم إنشاء الحساب بنجاح',
            'token'   => $token,
            'user'    => [
                'id'                => $user->id,
                'name'              => $user->name,
                'email'             => $user->email,
                'isAdmin'           => (bool) $user->isAdmin,
                'is_vip'            => (bool) $user->is_vip,
                'vip_subscribed_at' => $user->vip_subscribed_at,
                'userBalance'       => $user->userBalance,
            ]
        ], 201);
    }

    public function login(Request $request)
    {
        // 1. التحقق من صحة المدخلات القادمة من React
        $request->validate([
            'email'    => 'required|string|email',
            'password' => 'required|string',
        ]);

        // 2. البحث عن المستخدم في قاعدة البيانات عبر الإيميل
        $user = User::where('email', $request->email)->first();

        // 3. التأكد من وجود المستخدم ومطابقة كلمة المرور المشفرة
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'بيانات الاعتماد المدخلة غير صحيحة.'
            ], 401);
        }

        // 4. توليد توكن جديد للمستخدم
        $token = $user->createToken('auth_token')->plainTextToken;

        // 5. إرجاع التوكن وبيانات المستخدم للـ React
        return response()->json([
            'status'  => 'success',
            'message' => 'تم تسجيل الدخول بنجاح',
            'token'   => $token,
            'user'    => [
                'id'                => $user->id,
                'name'              => $user->name,
                'email'             => $user->email,
                'isAdmin'           => (bool) $user->isAdmin,
                'is_vip'            => (bool) $user->is_vip,
                'vip_subscribed_at' => $user->vip_subscribed_at,
                'userBalance'       => $user->userBalance,
            ]
        ], 200);
    }
    public function logout( Request $request)
    {
     $request->user()->currentAccessToken()->delete();
     return response()->json(['message'=>'تم تسجيل الخروج بنجاح']);
    }
        //dashboread admin
     public function index(Request $request){
       $users=User::query()->when($request->searsh ,function ($query)use ($request) {
      $query->where('name','like',"%{ $request->searsh }%");
       })->latest()->paginate(10);
       return response()->json($users, 200);
     }


    public function destroy(int $id)
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'المستخدم غير موجود أو تم حذفه مسبقاً.'
            ], 404);
        }
        $user->delete();
        return response()->json([
            'status'  => 'success',
            'message' => 'تم حذف المستخدم وجميع البيانات المرتبطة به بنجاح.'
        ], 200);
    }

    public function deposit(Request $request)
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        
        $request->validate([
            'amount' => 'required|numeric|min:1'
        ]);

        $amount = $request->amount;
        
        $user->increment('userBalance', $amount);

        return response()->json([
            'status' => 'success',
            'message' => 'تم إيداع المبلغ بنجاح',
            'new_balance' => $user->userBalance
        ], 200);
    }

    public function subscribeVip(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->is_vip) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Your VIP subscription is already active.',
            ], 400);
        }

        $price = self::VIP_SUBSCRIPTION_PRICE;

        if ($user->userBalance < $price) {
            return response()->json([
                'status'  => 'error',
                'message' => "Insufficient balance. VIP subscription costs \${$price}. Please deposit funds first.",
            ], 400);
        }

        DB::transaction(function () use ($user, $price) {
            $user->decrement('userBalance', $price);
            $user->is_vip = true;
            $user->vip_subscribed_at = now();
            $user->save();

            $admin = User::where('isAdmin', true)->first();
            if ($admin && $admin->id !== $user->id) {
                $admin->increment('userBalance', $price);
            }
        });

        $user->refresh();

        return response()->json([
            'status'      => 'success',
            'message'     => 'VIP subscription activated successfully!',
            'new_balance' => $user->userBalance,
            'user'        => [
                'id'                => $user->id,
                'name'              => $user->name,
                'email'             => $user->email,
                'isAdmin'           => (bool) $user->isAdmin,
                'is_vip'            => (bool) $user->is_vip,
                'vip_subscribed_at' => $user->vip_subscribed_at,
                'userBalance'       => $user->userBalance,
            ],
        ], 200);
    }

    public function updateUser(Request $request, int $id)
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'المستخدم غير موجود.',
            ], 404);
        }

        $data = $request->validate([
            'name'        => 'sometimes|required|string|max:255',
            'email'       => 'sometimes|required|string|email|max:255|unique:users,email,' . $id,
            'userBalance' => 'sometimes|required|numeric|min:0',
            'isAdmin'     => 'sometimes|boolean',
            'is_vip'      => 'sometimes|boolean',
        ]);

        if (array_key_exists('is_vip', $data)) {
            $data['vip_subscribed_at'] = $data['is_vip']
                ? ($user->vip_subscribed_at ?? now())
                : null;
        }

        $user->update($data);
        $user->refresh();

        return response()->json([
            'status'  => 'success',
            'message' => 'تم تحديث بيانات المستخدم بنجاح.',
            'user'    => $user,
        ], 200);
    }
}

