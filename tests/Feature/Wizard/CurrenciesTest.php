<?php

namespace Tests\Feature\Wizard;

use App\Jobs\Setting\CreateCurrency;
use App\Models\Setting\Currency;
use Tests\Feature\FeatureTestCase;

class CurrenciesTest extends FeatureTestCase
{
    public function testItShouldSeeCurrencyListPage()
    {
        $this->loginAs()
            ->get(route('wizard.currencies.index'))
            ->assertStatus(200)
            ->assertSeeText(trans('general.wizard'));
    }

    public function testItShouldCreateCurrency()
    {
        $request = $this->getRequest();

        $message = trans('messages.success.created', ['type' => trans_choice('general.currencies', 1)]);

        $this->loginAs()
            ->post(route('wizard.currencies.store'), $request)
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => $message,
            ]);

        $this->assertDatabaseHas('currencies', [
            'code' => $request['code'],
        ]);
    }

    public function testItShouldUpdateCurrency()
    {
        $request = $this->getRequest();

        $currency = $this->dispatch(new CreateCurrency($request));

        $request['name'] = $this->faker->text(15);

        $message = trans('messages.success.updated', ['type' => $request['name']]);

        $this->loginAs()
            ->patch(route('wizard.currencies.update', $currency->id), $request)
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => $message,
            ]);

        $this->assertDatabaseHas('currencies', [
            'code' => $request['code'],
        ]);
    }

    public function testItShouldSetDefaultCurrencyAndUnsetOthers()
    {
        $request = $this->getRequest();

        // Create two currencies for the same company
        $currencyA = $this->dispatch(new CreateCurrency($request));

        $requestB = $this->getRequest();
        $currencyB = $this->dispatch(new CreateCurrency($requestB));

        // Ensure both exist
        $this->assertDatabaseHas('currencies', ['id' => $currencyA->id]);
        $this->assertDatabaseHas('currencies', ['id' => $currencyB->id]);

        // Make currency B the default via wizard-style PATCH payload (including company_id)
        $payload = [
            'name' => $currencyB->name,
            'code' => $currencyB->code,
            'rate' => 1,
            'default_currency' => 1,
            'company_id' => $currencyB->company_id ?? 0,
        ];

        $message = trans('messages.success.updated', ['type' => $currencyB->name]);

        $this->loginAs()
            ->patch(route('wizard.currencies.update', $currencyB->id), $payload)
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => $message,
            ]);

        // Reload currencies and assert only currencyB is default
        $this->assertDatabaseHas('currencies', ['id' => $currencyB->id, 'default' => 1]);
        $this->assertDatabaseHas('currencies', ['id' => $currencyA->id, 'default' => 0]);
    }

    public function testItShouldDeleteCurrency()
    {
        $request = $this->getRequest();

        $currency = $this->dispatch(new CreateCurrency($request));

        $message = trans('messages.success.deleted', ['type' => $currency->name]);

        $this->loginAs()
            ->delete(route('wizard.currencies.destroy', $currency->id))
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => $message,
            ]);

        $this->assertSoftDeleted('currencies', [
            'code' => $request['code'],
        ]);
    }

    public function getRequest()
    {
        return Currency::factory()->enabled()->raw();
    }
}
