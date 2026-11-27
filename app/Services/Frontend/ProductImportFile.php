<?php

namespace App\Services\Frontend;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProductImportFile
{
    public const DEFAULT_FILE = 'data/customer-products-2026-11-26.json';

    public function load(?string $path = null): array
    {
        $path ??= resource_path(self::DEFAULT_FILE);
        if (!is_file($path) || filesize($path) > 10 * 1024 * 1024) {
            throw new \InvalidArgumentException('ไม่พบไฟล์ข้อมูล หรือไฟล์ใหญ่เกิน 10 MB');
        }
        $file = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        Validator::make($file, [
            'version' => ['required', 'integer', 'in:1'],
            'sources' => ['required', 'array', 'min:1'],
            'products' => ['required', 'array', 'min:1', 'max:10000'],
            'products.*.sku' => ['required', 'string', 'max:150', 'regex:/^[A-Za-z0-9._-]+$/', 'distinct:ignore_case'],
            'products.*.kind' => ['required', Rule::in(array_keys(config('frontend_catalog.kinds')))],
            'products.*.name' => ['required', 'string', 'max:255'],
            'products.*.description' => ['required', 'string', 'max:30000'],
            'products.*.brand' => ['present', 'string', 'max:100'],
            'products.*.tire_size' => ['present', 'nullable', 'string', 'max:100'],
            'products.*.specifications' => ['present', 'array'],
            'products.*.specifications.*' => ['string', 'max:200'],
            'products.*.sources' => ['required', 'array', 'min:1'],
        ])->validate();
        foreach ($file['products'] as $row) {
            $allowed = config('frontend_catalog.specifications.'.$row['kind'], []);
            if (array_diff(array_keys($row['specifications']), array_keys($allowed)) || ($row['kind'] !== 'tire' && $row['tire_size'] !== null)) {
                throw new \InvalidArgumentException('สเปกไม่ถูกต้อง: '.$row['sku']);
            }
        }
        return $file;
    }
}
