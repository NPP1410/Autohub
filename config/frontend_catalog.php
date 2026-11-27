<?php

return [
    // Switch explicitly after preparing/importing the products in the selected database.
    'source' => env('FRONTEND_CATALOG_SOURCE', 'database'),
    'kinds' => [
        'tire' => ['category_code' => 'AUTO-TIRE', 'label' => 'ยางรถยนต์', 'name_en' => 'Tires', 'default_image' => 'frontend-assets/images/product-L01.jpg'],
        'charger' => ['category_code' => 'AUTO-EV-CHARGER', 'label' => 'เครื่องชาร์จ EV และอุปกรณ์', 'name_en' => 'EV Chargers', 'default_image' => 'frontend-assets/images/product-02.jpg'],
    ],
    'specifications' => [
        'tire' => ['load_index' => 'ดัชนีรับน้ำหนัก', 'speed_rating' => 'สัญลักษณ์ความเร็ว', 'tread_pattern' => 'ลายดอกยาง', 'warranty' => 'การรับประกัน', 'ply_rating' => 'ชั้นผ้าใบ (PR)'],
        'charger' => ['power_kw' => 'กำลังชาร์จ (kW)', 'connector' => 'หัวชาร์จ', 'voltage' => 'แรงดันไฟฟ้า', 'phase' => 'ระบบไฟ', 'cable_length' => 'ความยาวสาย', 'equipment_type' => 'ประเภทอุปกรณ์', 'warranty' => 'การรับประกัน'],
    ],
];