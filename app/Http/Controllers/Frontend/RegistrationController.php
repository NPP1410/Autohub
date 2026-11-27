<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\Frontend\FrontendUser;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
class RegistrationController extends Controller {
    public function show(){if(Auth::guard('frontend')->check())return redirect()->route('frontend.home');return view('frontend.pages.register');}
    public function store(Request $request){
        $limiter=new RateLimiter(Cache::store(config('frontend.auth_rate_limit_store','file')));$key='frontend:register:'.hash('sha256',(string)$request->ip());
        if($limiter->tooManyAttempts($key,5))throw ValidationException::withMessages(['email'=>'สมัครสมาชิกหลายครั้งเกินไป กรุณารอสักครู่']);
        $limiter->hit($key,900);
        if(is_string($request->input('email')))$request->merge(['email'=>Str::lower(trim($request->input('email')))]);
        $data=$request->validate([
            'name'=>['required','string','max:150'],'email'=>['required','email','max:254','unique:frontend_users,email'],
            'phone'=>['required','string','max:30','regex:/^[0-9+() .\-]{7,30}$/'],
            ...app(\App\Services\Frontend\ThaiAddress::class)->rules(),
            'password'=>['required','string','confirmed','max:255',Password::min(8)->letters()->numbers()],
            'account_type'=>['prohibited'],'username'=>['prohibited'],'customer_id'=>['prohibited'],'is_active'=>['prohibited'],
        ], [], app(\App\Services\Frontend\ThaiAddress::class)->attributes());
        $data = array_merge($data, app(\App\Services\Frontend\ThaiAddress::class)->validated($data));
        unset($data['password_confirmation']);
        $user=new FrontendUser;$user->fill($data);$user->forceFill(['account_type'=>'b2c','username'=>null,'customer_id'=>null,'is_active'=>true])->save();
        Auth::guard('frontend')->login($user);$request->session()->regenerate();$request->session()->put('frontend.password_hash',$user->getAuthPassword());
        return redirect()->route('frontend.home')->with('frontend.status','สมัครสมาชิก B2C และเข้าสู่ระบบแล้ว')->with('frontend.status_icon','success');
    }
}