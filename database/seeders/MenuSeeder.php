<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Sample tables and menu, without any logins. Safe to load online. */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Main hall' => ['T1', 'T2', 'T3', 'T4', 'T5', 'T6'], 'Terrace' => ['R1', 'R2', 'R3'], 'Parcel' => ['P1', 'P2']] as $area => $numbers) {
            foreach ($numbers as $i => $number) {
                DiningTable::create(['number' => $number, 'area' => $area, 'seats' => $area === 'Parcel' ? 1 : ($i % 3 === 2 ? 6 : 4)]);
            }
        }

        // name, price in rupees, veg?
        $menu = [
            'Starters' => [['Paneer tikka', 240, true], ['Gobi 65', 180, true], ['Chicken 65', 260, false], ['Masala papad', 50, true]],
            'Main course' => [['Paneer butter masala', 260, true], ['Dal tadka', 170, true], ['Chicken curry', 290, false], ['Veg kolhapuri', 220, true]],
            'Rice and biryani' => [['Veg biryani', 210, true], ['Chicken biryani', 280, false], ['Jeera rice', 140, true]],
            'Breads' => [['Tandoori roti', 25, true], ['Butter naan', 50, true], ['Garlic naan', 65, true]],
            'Drinks' => [['Masala chai', 30, true], ['Sweet lassi', 80, true], ['Fresh lime soda', 70, true]],
            'Desserts' => [['Gulab jamun', 80, true], ['Kulfi', 90, true]],
        ];
        $position = 0;
        foreach ($menu as $name => $items) {
            $category = Category::create(['name' => $name, 'position' => ++$position]);
            foreach ($items as [$item, $rupees, $veg]) {
                $category->items()->create(['name' => $item, 'price' => $rupees * 100, 'tax_percent' => 5, 'is_veg' => $veg]);
            }
        }

        Setting::create(['key' => 'restaurant_name', 'value' => 'Demo Restaurant']);
    }
}
