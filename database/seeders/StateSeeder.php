<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StateSeeder extends Seeder
{
    public function run()
    {
        DB::insert("INSERT INTO `states` (`id`, `name`, `country_id`) VALUES
                            (1, 'Andaman and Nicobar Islands', 99),
                            (2, 'Andhra Pradesh', 99),
                            (3, 'Arunachal Pradesh', 99),
                            (4, 'Assam', 99),
                            (5, 'Bihar', 99),
                            (6, 'Chandigarh', 99),
                            (7, 'Chhattisgarh', 99),
                            (8, 'Dadra and Nagar Haveli', 99),
                            (9, 'Daman and Diu', 99),
                            (10, 'Delhi', 99),
                            (11, 'Goa', 99),
                            (12, 'Gujarat', 99),
                            (13, 'Haryana', 99),
                            (14, 'Himachal Pradesh', 99),
                            (15, 'Jammu and Kashmir', 99),
                            (16, 'Jharkhand', 99),
                            (17, 'Karnataka', 99),
                            (19, 'Kerala', 99),
                            (20, 'Lakshadweep', 99),
                            (21, 'Madhya Pradesh', 99),
                            (22, 'Maharashtra', 99),
                            (23, 'Manipur', 99),
                            (24, 'Meghalaya', 99),
                            (25, 'Mizoram', 99),
                            (26, 'Nagaland', 99),
                            (29, 'Orissa', 99),
                            (31, 'Pondicherry', 99),
                            (32, 'Punjab', 99),
                            (33, 'Rajasthan', 99),
                            (34, 'Sikkim', 99),
                            (35, 'Tamil Nadu', 99),
                            (36, 'Telangana', 99),
                            (37, 'Tripura', 99),
                            (39, 'Uttar Pradesh', 99),
                            (40, 'Uttarakhand', 99),
                            (41, 'West Bengal', 99);");
    }
}
