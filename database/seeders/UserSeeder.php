<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {
        User::create([
            'name' => 'Jacques AGNALA',
            'email' => 'jacques@formatec.tg',
            'password' => Hash::make('Formatec2025'),
            'role' => 'proprietaire',
            'face_id' => 'face_jacques_2025'
        ]);

        User::create([
            'name' => 'Eyram SOGLO',
            'email' => 'eyram@formatec.tg',
            'password' => Hash::make('Formatec2025'),
            'role' => 'administrateur'
        ]);

        $vendeurs = ['Afi AMOUZOU', 'Koffi ADJALLA', 'Mawulé TAY', 'Edem KPANTE', 'Yaovi DOGBE'];
        foreach ($vendeurs as $i => $name) {
            User::create([
                'name' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)).'@boutique.tg',
                'password' => Hash::make('vendeur123'),
                'role' => 'vendeur'
            ]);
        }
    }
}