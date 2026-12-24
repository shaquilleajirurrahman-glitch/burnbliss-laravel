<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    /**
     * Kupon contoh mengikuti desain Kelola Kupon: dua aktif, satu kedaluwarsa, satu nonaktif.
     */
    public function run(): void
    {
        $kupon = [
            ['kode' => 'MANIS10', 'jenis' => CouponType::Persen, 'nilai' => 10, 'min_belanja' => 50000, 'berlaku_sampai' => '2026-12-31', 'batas_pemakaian' => 100, 'aktif' => true],
            ['kode' => 'HEMAT15K', 'jenis' => CouponType::Nominal, 'nilai' => 15000, 'min_belanja' => 100000, 'berlaku_sampai' => '2026-12-31', 'batas_pemakaian' => 50, 'aktif' => true],
            ['kode' => 'RAME20', 'jenis' => CouponType::Persen, 'nilai' => 20, 'min_belanja' => 150000, 'berlaku_sampai' => '2026-12-15', 'batas_pemakaian' => 30, 'aktif' => true],
            ['kode' => 'NEWBIE5', 'jenis' => CouponType::Persen, 'nilai' => 5, 'min_belanja' => 0, 'berlaku_sampai' => '2027-01-31', 'batas_pemakaian' => 200, 'aktif' => false],
        ];

        foreach ($kupon as $data) {
            Coupon::create($data);
        }
    }
}
