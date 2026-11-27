<?php
namespace App\Services\Frontend;
use App\Models\Frontend\FrontendUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
class BusinessDocuments {
    public const LABELS=['dbd'=>'หนังสือรับรอง DBD','authorized_id'=>'บัตรประจำตัวผู้มีอำนาจ','shop_photo'=>'รูปภาพร้าน'];
    public function save(FrontendUser $user,Request $request,array &$created,array &$replaced):void {
        $incoming=$request->file('shop_photos',[]);
        if(DB::table('frontend_business_documents')->where('frontend_user_id',$user->id)->where('kind','shop_photo')->count()+count($incoming)>5)
            throw ValidationException::withMessages(['shop_photos'=>'เก็บรูปภาพร้านได้สูงสุด 5 รูป กรุณาลบรูปเดิมก่อนเพิ่ม']);
        foreach(['dbd'=>$request->file('dbd'),'authorized_id'=>$request->file('authorized_id'),'shop_photo'=>$incoming] as $kind=>$uploads){
            foreach(is_array($uploads)?$uploads:array_filter([$uploads]) as $file){
                $path=$file->store('business/'.$user->id,'frontend_private');$created[]=$path;
                if($kind!=='shop_photo'){
                    $old=DB::table('frontend_business_documents')->where('frontend_user_id',$user->id)->where('kind',$kind)->get();
                    foreach($old as $item)$replaced[]=$item->path;
                    DB::table('frontend_business_documents')->whereIn('id',$old->pluck('id'))->delete();
                }
                DB::table('frontend_business_documents')->insert(['frontend_user_id'=>$user->id,'kind'=>$kind,'path'=>$path,
                    'original_name'=>mb_substr(basename(str_replace('\\','/',$file->getClientOriginalName())),0,200),
                    'mime'=>$file->getMimeType(),'size'=>$file->getSize(),'created_at'=>now(),'updated_at'=>now()]);
            }
        }
    }
    public static function download(object $document){
        abort_unless(Storage::disk('frontend_private')->exists($document->path),404);
        return Storage::disk('frontend_private')->download($document->path,$document->kind.'-'.$document->id.'.'.pathinfo($document->path,PATHINFO_EXTENSION),
            ['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
}