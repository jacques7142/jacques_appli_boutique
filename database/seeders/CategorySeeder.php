<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run()
    {
        $cats = ['Pagnes & Tissus', 'Électroménager', 'Cosmétiques', 'Alimentation', 'Accessoires Mode', 'Téléphonie'];
        foreach ($cats as $cat) {
            Category::create(['name' => $cat]);
        }
    }
}