<?php

namespace Database\Seeders;

use App\Models\Direction;
use Illuminate\Database\Seeder;

class DirectionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'parks' => 'Уборка парков и скверов',
            'water' => 'Очистка берегов водоёмов',
            'streets' => 'Уборка городских улиц',
            'greening' => 'Озеленение территорий',
        ] as $slug => $name) {
            Direction::forceCreate(['slug' => $slug, 'name' => $name]);
        }
    }
}
