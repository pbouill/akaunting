<?php

namespace App\Utilities;

use Akaunting\Money\Money;
use App\Models\Setting\Currency;

class Overrider
{
    public static $company_id;

    public static function load($type)
    {
        // Overrides apply per company
        $company_id = company_id();
        if (empty($company_id)) {
            return;
        }

        static::$company_id = $company_id;

        $method = 'load' . ucfirst($type);

        static::$method();
    }

    protected static function loadSettings()
    {
        // Timezone
        $timezone = setting('localisation.timezone');

        if (empty($timezone)) {
            $timezone = config('setting.fallback.localisation.timezone');
        }

        config(['app.timezone' => $timezone]);
        date_default_timezone_set(config('app.timezone'));

        // Email
        $email_protocol = setting('email.protocol', 'mail');
        config(['mail.default' => $email_protocol]);

        // From name: email setting > company name
        $from_name = setting('email.from_name') ?: setting('company.name');
        config(['mail.from.name' => $from_name]);

        // From address: email setting > company email (with domain normalization)
        $from_email = setting('email.from_email') ?: setting('company.email');
        config(['mail.from.address' => static::normalizeEmailDomain($from_email, 'noreply.seawall.io')]);

        // Reply-to: email setting > from_email > company email
        $reply_to_name = setting('email.reply_to_name') ?: $from_name;
        $reply_to_email = setting('email.reply_to_email') ?: $from_email ?: setting('company.email');
        config(['mail.reply_to.name' => $reply_to_name]);
        config(['mail.reply_to.address' => $reply_to_email]);

        if ($email_protocol == 'sendmail') {
            config(['mail.mailers.sendmail.path' => setting('email.sendmail_path')]);
        } elseif ($email_protocol == 'smtp') {
            config(['mail.mailers.smtp.host' => setting('email.smtp_host')]);
            config(['mail.mailers.smtp.port' => setting('email.smtp_port')]);
            config(['mail.mailers.smtp.username' => setting('email.smtp_username')]);
            config(['mail.mailers.smtp.password' => setting('email.smtp_password')]);
            config(['mail.mailers.smtp.encryption' => setting('email.smtp_encryption')]);
        }

        // Locale
        if (! session('locale')) {
            $locale = user()->locale ?? setting('default.locale');

            app()->setLocale($locale);
        }

        // Set locale for Money package
		Money::setLocale(app()->getLocale());

        // Money
        config(['money.defaults.currency' => setting('default.currency')]);

        // Set app url dynamically if empty
        if (! config('app.url')) {
            config(['app.url' => url('/')]);
        }
    }

    protected static function loadCurrencies()
    {
        $currencies = Currency::all();

        foreach ($currencies as $currency) {
            // If currency is not set in config, add it
            if (! config("money.currencies.{$currency->code}")) {
                config(['money.currencies.' . $currency->code => [
                    'code' => $currency->code,
                    'subunit' => 100,
                ]]);
            }

            config(['money.currencies.' . $currency->code . '.name' => $currency->name]);
            config(['money.currencies.' . $currency->code . '.rate' => $currency->rate]);
            config(['money.currencies.' . $currency->code . '.precision' => $currency->precision]);
            config(['money.currencies.' . $currency->code . '.symbol' => $currency->symbol]);
            config(['money.currencies.' . $currency->code . '.symbol_first' => $currency->symbol_first]);
            config(['money.currencies.' . $currency->code . '.decimal_mark' => $currency->decimal_mark]);
            config(['money.currencies.' . $currency->code . '.thousands_separator' => $currency->thousands_separator]);
        }

        // Set currencies with new settings
        \Akaunting\Money\Currency::setCurrencies(config('money.currencies'));
    }

    /**
     * Normalize email address to use a specific domain.
     * Extracts the local part (before @) and appends the specified domain.
     *
     * @param string|null $email The original email address
     * @param string $domain The domain to use (e.g., 'noreply.seawall.io')
     * @return string The normalized email address
     */
    protected static function normalizeEmailDomain($email, $domain)
    {
        if (empty($email)) {
            return "noreply@{$domain}";
        }

        // Extract local part (before @)
        $parts = explode('@', $email, 2);
        $local_part = $parts[0] ?? 'noreply';

        // Sanitize local part (remove any invalid characters)
        $local_part = preg_replace('/[^a-zA-Z0-9._+-]/', '', $local_part);
        
        // If local part is empty after sanitization, use default
        if (empty($local_part)) {
            $local_part = 'noreply';
        }

        return "{$local_part}@{$domain}";
    }
}
