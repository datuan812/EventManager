<?php

namespace Database\Seeders;

use App\Models\WorkType;
use Illuminate\Database\Seeder;

class WorkTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['EVENT' => 'Sự kiện', 'WAREHOUSE' => 'Kho thiết bị', 'OFFICE' => 'Văn phòng', 'TRANSPORT' => 'Vận chuyển', 'SURVEY' => 'Khảo sát', 'MAINTENANCE' => 'Bảo trì', 'TRAINING' => 'Đào tạo', 'OTHER' => 'Công việc khác'] as $code => $name) {
            WorkType::firstOrCreate(['code' => $code], ['name' => $name, 'requires_event' => $code === 'EVENT']);
        }
    }
}
