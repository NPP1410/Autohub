<?php
namespace App\Http\Controllers\Webpanel;
use App\Http\Controllers\Controller;
use App\Models\Frontend\FrontendUser;
use App\Services\Frontend\BusinessDocuments;
use App\Services\Frontend\MemberAdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
class FrontendMemberController extends Controller {
    public function __construct(private MemberAdminAccess $access){}
    public function index(Request $request){
        $this->access->check();$query=FrontendUser::query();
        if(!$this->access->allCustomers())$query->whereIn('customer_id',$this->access->customers()->select('id'));
        if(is_string($request->query('q')) && trim($request->query('q'))!==''){
            $term='%'.mb_substr(trim($request->query('q')),0,150).'%';$query->where(fn($q)=>$q->where('name','like',$term)->orWhere('email','like',$term)->orWhere('username','like',$term));
        }
        return $this->view('index',['members'=>$query->latest('id')->paginate(20)->withQueryString()]);
    }
    public function form(?int $id=null){
        $this->access->check($id?'edit':'add');$member=$id?FrontendUser::findOrFail($id):new FrontendUser;
        if($id)$this->access->member($member);
        return $this->view('form',['member'=>$member,'business'=>$id?DB::table('frontend_business_profiles')->where('frontend_user_id',$id)->first():null,
            'documents'=>$id?DB::table('frontend_business_documents')->where('frontend_user_id',$id)->get():collect(),
            'customers'=>$this->access->customers()->where('isActive','Y')->orderBy('name')->get(['id','code','name'])]);
    }
    public function save(Request $request,?int $id=null){
        $this->access->check($id?'edit':'add');$user=$id?FrontendUser::findOrFail($id):new FrontendUser;
        if($id)$this->access->member($user);$new=!$id || !$user->isBusiness();
        foreach(['email','username'] as $key)if(is_string($request->input($key)))$request->merge([$key=>Str::lower(trim($request->input($key)))]);
        $rules=['customer_id'=>['required','integer'],'username'=>['required','string','regex:/^[a-z0-9][a-z0-9._-]{2,79}$/',Rule::unique('frontend_users')->ignore($id)],
            'email'=>['required','email','max:254',Rule::unique('frontend_users')->ignore($id)],'company_name'=>['required','string','max:255'],
            'password'=>[$new?'required':'nullable','string','confirmed','max:255',Password::min(8)->letters()->numbers()],
            'is_active'=>['required','boolean'],'shipping_address'=>['nullable','string','max:2000']];
        foreach(['shop_name','owner_name','contact_name'] as $key)$rules[$key]=['nullable','string','max:255'];
        foreach(['owner_phone','contact_phone'] as $key)$rules[$key]=['nullable','string','max:50'];
        $rules['company_address']=['nullable','string','max:2000'];
        if($id && !$user->isBusiness())$rules['confirm_b2b']=['accepted'];
        $data=$request->validate($rules);
        $customer=$this->access->customers()->where('isActive','Y')->findOrFail($data['customer_id']);
        DB::transaction(function()use($data,$user,$customer){
            $user->forceFill(['account_type'=>'b2b','username'=>$data['username'],'email'=>$data['email'],'name'=>mb_substr($data['company_name'],0,150),
                'phone'=>$data['owner_phone']??null,'customer_id'=>$customer->id,'shipping_address'=>$data['shipping_address']??null,
                'is_active'=>(bool)$data['is_active'],'google_subject'=>null]);
            if($user->isDirty('shipping_address'))$user->forceFill(array_fill_keys(['shipping_address_line','shipping_province_code','shipping_district_code','shipping_subdistrict_code','shipping_postal_code'],null));
            if(!empty($data['password']))$user->forceFill(['password'=>Hash::make($data['password']),'remember_token'=>Str::random(60)]);
            $user->save();
            $profile=array_intersect_key($data,array_flip(['company_name','shop_name','owner_name','owner_phone','company_address','contact_name','contact_phone']));
            DB::table('frontend_business_profiles')->upsert([array_merge($profile,['frontend_user_id'=>$user->id,'created_at'=>now(),'updated_at'=>now()])],['frontend_user_id'],array_merge(array_keys($profile),['updated_at']));
        });
        return redirect()->route('webpanel.frontend-members.edit',['id'=>$user->id])->with('frontend.status','บันทึกบัญชี B2B แล้ว')->with('frontend.status_icon','success');
    }
    public function document(int $id){
        $this->access->check();$doc=DB::table('frontend_business_documents')->where('id',$id)->first();abort_unless($doc,404);
        $this->access->member(FrontendUser::findOrFail($doc->frontend_user_id));return BusinessDocuments::download($doc);
    }
    private function view(string $name,array $data){
        return view('back-end.pages.frontend-members.'.$name,array_merge(['prefix'=>'back-end','segment'=>'webpanel','folder'=>'customer','name_page'=>'สมาชิกหน้าบ้าน',
            'navs'=>[['url'=>'webpanel/customer','name'=>'ลูกค้า','last'=>0],['url'=>'webpanel/customer/frontend-members','name'=>'สมาชิก B2C / B2B','last'=>1]]],$data));
    }
}