<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * This app has no local database. Every entity (tenants, users, roles,
     * assessments, ...) lives in the georisk-platform FastAPI backend.
     * Nothing to seed on the Laravel side.
     */
    public function run(): void
    {
    }
}
