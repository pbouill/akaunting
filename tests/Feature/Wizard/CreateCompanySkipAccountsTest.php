<?php

namespace Tests\Feature\Wizard;

use App\Jobs\Common\CreateCompany;
use App\Models\Banking\Account;
use Tests\Feature\FeatureTestCase;

class CreateCompanySkipAccountsTest extends FeatureTestCase
{
    public function testCreateCompanyWithSkipAccountsDoesNotCreateAccounts()
    {
        $request = [
            'name' => 'Skip Accounts Co',
            'email' => 'skip@company.test',
            'currency' => 'USD',
            'skip_accounts' => true,
        ];

        $company = $this->dispatch(new CreateCompany($request));

        $this->assertDatabaseHas('companies', ['id' => $company->id]);

        $this->assertEquals(0, Account::where('company_id', $company->id)->count());
    }

    public function testDefaultAccountsCreatedAfterSettingDefaultCurrency()
    {
        $request = [
            'name' => 'Deferred Accounts Co',
            'email' => 'deferred@company.test',
            'currency' => 'CAD',
            'skip_accounts' => true,
        ];

        $company = $this->dispatch(new CreateCompany($request));

        // No accounts initially
        $this->assertEquals(0, Account::where('company_id', $company->id)->count());

        // Simulate setting default currency via UpdateCurrency flow
        // We'll dispatch the CreateDefaultAccountsForCompany job directly
        $this->dispatch(new \App\Jobs\Banking\CreateDefaultAccountsForCompany([
            'company_id' => $company->id,
            'currency_code' => 'CAD'
        ]));

        $this->assertGreaterThan(0, Account::where('company_id', $company->id)->count());
    }
}
