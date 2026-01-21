<?php
require __DIR__ . '/../vendor/autoload.php';
use App\Models\Setting\Currency;
$currencies = Currency::all();
foreach ($currencies as $c) {
    echo $c->id . ' ' . $c->name . ' ' . $c->code . ' default:' . ($c->default?1:0) . ' company:' . ($c->company_id ?? 'NULL') . PHP_EOL;
}
