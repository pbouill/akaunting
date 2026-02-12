<?php

namespace App\Jobs\Banking;

use App\Abstracts\Job;
use App\Jobs\Banking\CreateAccount;
use App\Models\Banking\Account;

class CreateDefaultAccountsForCompany extends Job implements \App\Interfaces\Job\ShouldCreate
{
    public function handle(): void
    {
        $company_id = $this->request->get('company_id');
        $currency_code = $this->request->get('currency_code', 'USD');

        if (!$company_id) {
            return;
        }

        // If accounts already exist, do nothing
        $existing = Account::where('company_id', $company_id)->first();
        if ($existing) {
            return;
        }

        // Create a basic cash account (mirror seeder behavior)
        $account = $this->dispatch(new CreateAccount([
            'company_id' => $company_id,
            'name' => trans('demo.accounts.cash'),
            'number' => '1',
            'currency_code' => $currency_code,
            'bank_name' => trans('demo.accounts.cash'),
            'enabled' => '1',
            'created_from' => 'core::auto',
            'default_account' => 1,
        ]));

        // CreateAccount job will set default.account via its logic
    }
}
