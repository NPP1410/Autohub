<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Services\Frontend\BusinessDocuments;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
class ProfileController extends Controller {
    public function update(Request $request,BusinessDocuments $documents){
        $user=$request->user('frontend');$business=$user->isBusiness();
        if(is_string($request->input('email')))$request->merge(['email'=>Str::lower(trim($request->input('email')))]);
        $limit=!$business && $request->input('email')!==$user->email?$this->passwordAttempt($request):null;
        $rules=['email'=>['required','email','max:254',Rule::unique('frontend_users')->ignore($user->id)],
            ...app(\App\Services\Frontend\ThaiAddress::class)->rules(),'username'=>['prohibited'],'password'=>['prohibited'],
            'account_type'=>['prohibited'],'customer_id'=>['prohibited'],'is_active'=>['prohibited']];
        if($business){
            foreach(['company_name','shop_name','owner_name','contact_name'] as $key)$rules[$key]=['required','string','max:255'];
            foreach(['owner_phone','contact_phone'] as $key)$rules[$key]=['required','string','max:50','regex:/^[0-9+() .\-]{7,50}$/'];
            $rules['company_address']=['required','string','max:2000'];
            foreach(['dbd','authorized_id'] as $key)$rules[$key]=['nullable','file','mimes:pdf,jpg,jpeg,png,webp','extensions:pdf,jpg,jpeg,png,webp','max:5120'];
            $rules['shop_photos']=['nullable','array','max:5'];$rules['shop_photos.*']=['file','image','mimes:jpg,jpeg,png,webp','extensions:jpg,jpeg,png,webp','max:5120'];
        }else{
            $rules['name']=['required','string','max:150'];$rules['phone']=['required','string','max:30','regex:/^[0-9+() .\-]{7,30}$/'];
            $rules['current_password']=[Rule::requiredIf($request->input('email')!==$user->email),'nullable','string','max:4096','current_password:frontend'];
            foreach(['dbd','authorized_id','shop_photos'] as $key)$rules[$key]=['prohibited'];
        }
        $data=$request->validate($rules, [], app(\App\Services\Frontend\ThaiAddress::class)->attributes());
        $shipping=app(\App\Services\Frontend\ThaiAddress::class)->validated($data);$created=[];$replaced=[];
        try{DB::transaction(function()use($request,$data,$shipping,$user,$business,$documents,&$created,&$replaced){
            // Serialize document replacement and limit checks for a single account.
            DB::table('frontend_users')->where('id',$user->id)->lockForUpdate()->first();
            $user->email=$data['email'];$user->forceFill($shipping);
            if($business){
                $profile=array_intersect_key($data,array_flip(['company_name','shop_name','owner_name','owner_phone','company_address','contact_name','contact_phone']));
                DB::table('frontend_business_profiles')->upsert([array_merge($profile,['frontend_user_id'=>$user->id,'created_at'=>now(),'updated_at'=>now()])],['frontend_user_id'],array_merge(array_keys($profile),['updated_at']));
                $user->name=mb_substr($data['company_name'],0,150);$user->phone=$data['owner_phone'];
                $documents->save($user,$request,$created,$replaced);
            }else{$user->name=$data['name'];$user->phone=$data['phone'];}
            if($user->isDirty('email'))$user->forceFill(['google_subject'=>null]);$user->save();
        });}catch(\Throwable $exception){foreach($created as $path)Storage::disk('frontend_private')->delete($path);throw $exception;}
        foreach($replaced as $path)Storage::disk('frontend_private')->delete($path);
        if($limit)$limit[0]->clear($limit[1]);
        return redirect()->route('frontend.page',['page'=>'edit-profile'])->with('frontend.status','บันทึกโปรไฟล์เรียบร้อยแล้ว')->with('frontend.status_icon','success');
    }
    public function password(Request $request){
        abort_if($request->user('frontend')->isBusiness(),403,'บัญชี B2B ต้องให้แอดมินจัดการรหัสผ่าน');
        [$limiter,$key]=$this->passwordAttempt($request);
        $data=$request->validate(['current_password'=>['required','string','max:4096','current_password:frontend'],
            'password'=>['required','string','confirmed','different:current_password','max:255',Password::min(8)->letters()->numbers()]]);
        $user=$request->user('frontend');$user->forceFill(['password'=>Hash::make($data['password']),'remember_token'=>Str::random(60)])->save();
        $request->session()->put('frontend.password_hash',$user->getAuthPassword());$limiter->clear($key);$request->session()->regenerate();
        return redirect()->route('frontend.page',['page'=>'edit-profile'])->with('frontend.status','เปลี่ยนรหัสผ่านเรียบร้อยแล้ว')->with('frontend.status_icon','success');
    }
    public function document(Request $request,int $id){
        $doc=DB::table('frontend_business_documents')->where('id',$id)->where('frontend_user_id',$request->user('frontend')->id)->first();abort_unless($doc && $request->user('frontend')->isBusiness(),404);
        return BusinessDocuments::download($doc);
    }
    public function deleteDocument(Request $request,int $id){
        $doc=DB::table('frontend_business_documents')->where('id',$id)->where('frontend_user_id',$request->user('frontend')->id)->first();abort_unless($doc && $request->user('frontend')->isBusiness(),404);
        DB::table('frontend_business_documents')->where('id',$doc->id)->delete();Storage::disk('frontend_private')->delete($doc->path);
        return redirect()->route('frontend.page',['page'=>'edit-profile'])->with('frontend.status','ลบเอกสารแล้ว')->with('frontend.status_icon','success');
    }
    private function passwordAttempt(Request $request):array{
        $limiter=new RateLimiter(Cache::store(config('frontend.auth_rate_limit_store','file')));$key='frontend:profile-password:'.hash('sha256',$request->user('frontend')->id.'|'.$request->ip());
        if($limiter->tooManyAttempts($key,5))throw ValidationException::withMessages(['current_password'=>'ลองรหัสผ่านหลายครั้งเกินไป กรุณารอสักครู่']);$limiter->hit($key,60);return[$limiter,$key];
    }
}