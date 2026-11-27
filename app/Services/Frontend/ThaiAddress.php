<?php

namespace App\Services\Frontend;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ThaiAddress
{
    private ?array $data = null;

    public function data(): array
    {
        return $this->data ??= json_decode(file_get_contents(resource_path('data/thai-addresses.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public function options(string $province = '', string $district = ''): array
    {
        $data = $this->data();
        return [
            'provinces' => array_values($data['provinces']),
            'districts' => array_values(array_filter($data['districts'], fn ($row) => $row['province'] === $province)),
            'subdistricts' => array_values(array_filter($data['subdistricts'], fn ($row) => $row['district'] === $district && $row['province'] === $province)),
        ];
    }

    public function rules(): array
    {
        return [
            'shipping_address_line' => ['required', 'string', 'max:1000'],
            'shipping_province_code' => ['required', 'string', 'regex:/^\d{2}$/'],
            'shipping_district_code' => ['required', 'string', 'regex:/^\d{4}$/'],
            'shipping_subdistrict_code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'shipping_postal_code' => ['required', 'string', 'regex:/^\d{5}$/'],
        ];
    }

    public function attributes(): array
    {
        return ['shipping_address_line'=>'บ้านเลขที่/ถนน', 'shipping_province_code'=>'จังหวัด',
            'shipping_district_code'=>'เขต/อำเภอ', 'shipping_subdistrict_code'=>'แขวง/ตำบล', 'shipping_postal_code'=>'รหัสไปรษณีย์'];
    }

    public function validated(array $input): array
    {
        $data = $this->data();
        $province = $data['provinces'][$input['shipping_province_code']] ?? null;
        $district = $data['districts'][$input['shipping_district_code']] ?? null;
        $subdistrict = $data['subdistricts'][$input['shipping_subdistrict_code']] ?? null;
        if (!$province || !$district || $district['province'] !== $province['code']) {
            throw ValidationException::withMessages(['shipping_district_code'=>'กรุณาเลือกเขต/อำเภอที่อยู่ในจังหวัดที่เลือก']);
        }
        if (!$subdistrict || $subdistrict['district'] !== $district['code'] || $subdistrict['province'] !== $province['code']) {
            throw ValidationException::withMessages(['shipping_subdistrict_code'=>'กรุณาเลือกแขวง/ตำบลที่อยู่ในเขต/อำเภอที่เลือก']);
        }
        if (!in_array($input['shipping_postal_code'], array_column($subdistrict['postcodes'], 'code'), true)) {
            throw ValidationException::withMessages(['shipping_postal_code'=>'รหัสไปรษณีย์ไม่ตรงกับพื้นที่ที่เลือก']);
        }
        $values = array_intersect_key($input, $this->rules());
        $values['shipping_address_line'] = trim($values['shipping_address_line']);
        $bangkok = $province['code'] === '10';
        $values['shipping_address'] = implode(' ', [$values['shipping_address_line'],
            ($bangkok?'แขวง':'ตำบล').$subdistrict['name'], ($bangkok?'เขต':'อำเภอ').$district['name'],
            ($bangkok?'':'จังหวัด').$province['name'], $values['shipping_postal_code']]);
        return $values;
    }
}
