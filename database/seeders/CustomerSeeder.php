<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Akun pelanggan contoh untuk pengembangan (sama dengan tokoh di desain: Siti Aminah).
     * Password hanya untuk lingkungan lokal; jangan dipakai di produksi.
     */
    public function run(): void
    {
        Customer::create([
            'name' => 'Siti Aminah',
            'email' => 'siti@email.com',
            'phone' => '081234567890',
            'password' => 'Siti12345',
        ]);
    }
}
