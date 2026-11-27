<?php
namespace App\Services\Frontend;
use App\Helpers\Helper;
use App\Models\Backend\CustomerModel;
use App\Models\Frontend\FrontendUser;
use Illuminate\Support\Facades\Auth;
class MemberAdminAccess {
    public function check(string $action='view'):void{
        abort_unless(Auth::guard('admin')->check() && Helper::admin()?->isActive === 'Y',403);
        $allowed=match($action){'add'=>Helper::canAdd('customer'),'edit'=>Helper::canEdit('customer'),default=>Helper::canView('customer')};
        abort_unless($allowed,403);
    }
    public function customers(){
        $query=CustomerModel::query();
        if(!Helper::canViewAllCustomers())$query->where('user_id',Auth::guard('admin')->id());
        return $query;
    }
    public function member(FrontendUser $user):void{
        if(!Helper::canViewAllCustomers())abort_unless($user->customer_id && $this->customers()->whereKey($user->customer_id)->exists(),403);
    }
    public function allCustomers():bool{return Helper::canViewAllCustomers();}
}