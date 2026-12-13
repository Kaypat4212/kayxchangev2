<?php
namespace App\Services;
use App\Models\AdminSetting;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
class VirtualCardNamePolicy {
    public static function enabled(): bool {return filter_var(AdminSetting::getSetting('virtual_card_custom_names_enabled','0'),FILTER_VALIDATE_BOOLEAN);}
    public static function validateRequestedName(mixed $name): ?string {
        $data=Validator::make(['cardholder_name'=>$name],['cardholder_name'=>[Rule::prohibitedIf(!self::enabled()),'nullable','string','min:2','max:120']])->validate();
        return isset($data['cardholder_name']) && trim($data['cardholder_name'])!==''?trim($data['cardholder_name']):null;
    }
}
