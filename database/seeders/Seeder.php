<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

abstract class Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    abstract public function run(): void;
}
