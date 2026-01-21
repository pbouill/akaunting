<x-layouts.admin>
    <x-slot name="title">{{ trans('documents.convert_to_recurring') }}</x-slot>

    <x-slot name="content">
        <x-form.container>
            <x-form id="convert-to-recurring" method="POST" :route="['bills.store-recurring', $bill->id]">
                <x-form.section>
                    <x-slot name="head">
                        <x-form.section.head title="{{ trans('recurring.recurring') }}" description="{{ trans('recurring.form_description.schedule', ['type' => trans_choice('general.bills', 1)]) }}" />
                    </x-slot>

                    <x-slot name="body">
                        <x-form.group.select name="recurring_frequency" label="{{ trans('recurring.frequency') }}" :options="[
                            'daily' => trans('recurring.daily'),
                            'weekly' => trans('recurring.weekly'),
                            'monthly' => trans('recurring.monthly'),
                            'yearly' => trans('recurring.yearly'),
                            'custom' => trans('recurring.custom'),
                        ]" :selected="'monthly'" change="onChangeRecurringFrequency" />

                        <div v-show="recurring.customFrequency">
                            <x-form.group.select name="recurring_custom_frequency" label="{{ trans('recurring.frequency') }}" :options="[
                                'daily' => trans('recurring.days'),
                                'weekly' => trans('recurring.weeks'),
                                'monthly' => trans('recurring.months'),
                                'yearly' => trans('recurring.years'),
                            ]" :selected="'monthly'" />
                        </div>

                        <div v-show="recurring.customFrequency">
                            <x-form.group.text name="recurring_interval" label="{{ trans('recurring.every') }}" value="1" />
                        </div>

                        <x-form.group.date name="recurring_started_at" label="{{ trans('recurring.limit_date', ['type' => trans_choice('general.bills', 1)]) }}" icon="calendar_today" value="{{ now()->format(company_date_format()) }}" show-date-format="{{ company_date_format() }}" date-format="Y-m-d" />

                        <x-form.group.select name="recurring_limit" label="{{ trans('recurring.limit_middle') }}" :options="[
                            'count' => trans('recurring.after'),
                            'date' => trans('recurring.on'),
                            'never' => trans('recurring.never'),
                        ]" :selected="'never'" change="onChangeRecurringLimit" />

                        <div v-show="recurring.limitCount">
                            <x-form.group.text name="recurring_limit_count" label="{{ trans('recurring.times') }}" value="0" />
                        </div>

                        <div v-show="recurring.limitDate">
                            <x-form.group.date name="recurring_limit_date" label="{{ trans('recurring.on') }}" icon="calendar_today" value="{{ now()->addYear()->format(company_date_format()) }}" show-date-format="{{ company_date_format() }}" date-format="Y-m-d" />
                        </div>

                        <x-form.group.toggle name="recurring_send_email" label="{{ trans('recurring.send_email_auto') }}" :value="false" />
                    </x-slot>
                </x-form.section>

                <x-form.section>
                    <x-slot name="head">
                        <x-form.section.head title="{{ trans('general.summary') }}" description="{{ trans('documents.convert_to_recurring_description') }}" />
                    </x-slot>

                    <x-slot name="body">
                        <div class="sm:col-span-6">
                            <div class="bg-gray-50 rounded-lg p-4">
                                <p class="text-sm text-gray-600 mb-2">
                                    <strong>{{ trans_choice('general.bills', 1) }}:</strong> {{ $bill->document_number }}
                                </p>
                                <p class="text-sm text-gray-600 mb-2">
                                    <strong>{{ trans_choice('general.vendors', 1) }}:</strong> {{ $bill->contact_name }}
                                </p>
                                <p class="text-sm text-gray-600 mb-2">
                                    <strong>{{ trans('general.amount') }}:</strong> <x-money :amount="$bill->amount" :currency="$bill->currency_code" />
                                </p>
                                <p class="text-sm text-gray-500 mt-4">
                                    <em>{{ trans('documents.convert_to_recurring_note') }}</em>
                                </p>
                            </div>
                        </div>
                    </x-slot>
                </x-form.section>

                <x-form.section>
                    <x-slot name="foot">
                        <x-form.buttons :cancel="route('bills.show', $bill->id)" />
                    </x-slot>
                </x-form.section>
            </x-form>
        </x-form.container>
    </x-slot>

    <x-script folder="purchases" file="bills" />
</x-layouts.admin>

