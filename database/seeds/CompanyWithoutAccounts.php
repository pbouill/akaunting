<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;

class CompanyWithoutAccounts extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Same as Company seeder but without Accounts
        $this->call(Categories::class);
        $this->call(Currencies::class);
        $this->call(EmailTemplates::class);
        $this->call(Modules::class);
        $this->call(Reports::class);
        $this->call(Settings::class);
    }
}
