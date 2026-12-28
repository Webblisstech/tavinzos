<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\GrowApi;
use App\Support\GrowShop;
use App\Support\PlayApi;
use App\Support\PlayShop;
use App\Support\SwiftKash;
use App\Support\TelegramApi;
use App\Support\TelegramShop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Admin control panel for the settings table. The SCHEMA below is the single
 * source of truth: it defines every editable setting, its type, group and how
 * it renders. Values are read from and written to the settings table, and the
 * settings cache is cleared on save so changes take effect at once.
 */
class AdminSettingsController extends Controller
{
    /**
     * key => [type, group, label, hint, input]
     * input: text | number | toggle | select:opt1,opt2
     */
    private const SCHEMA = [
        // ── Site ──────────────────────────────────────────────────────
        'site.name'                  => ['string', 'Site', 'Site name', 'Shown across the app and in emails.', 'text'],
        'site.tutorial_url'          => ['string', 'Site', 'Buy-page video (embed URL)', 'YouTube/Vimeo EMBED url shown on the numbers page.', 'text'],
        'site.deposit_tutorial_url'  => ['string', 'Site', 'Deposit video (embed URL)', 'EMBED url shown on the wallet page.', 'text'],

        // ── Currency ──────────────────────────────────────────────────
        'numbers.currency.symbol'    => ['string', 'Currency', 'Currency symbol', 'e.g. ₦, $, £.', 'text'],
        'numbers.currency.code'      => ['string', 'Currency', 'Currency code', 'e.g. NGN, USD.', 'text'],
        'numbers.currency.decimals'  => ['int',    'Currency', 'Decimal places', '0 for whole naira, 2 for cents.', 'number'],
        'numbers.currency.usd_rate'  => ['float',  'Currency', 'USD → local rate', 'How many local units per 1 USD of upstream cost.', 'number'],

        // ── Pricing ───────────────────────────────────────────────────
        'numbers.markup.mode'        => ['string', 'Pricing', 'General profit type', 'A server uses this until you give it its own below.', 'select:percent,flat'],
        'numbers.markup.value'       => ['float',  'Pricing', 'General profit', 'A server uses this until you give it its own below.', 'number'],
        'numbers.usa.markup_mode'  => ['string', 'Pricing', 'USA Server 1 profit type', 'percent: added to the cost. flat: the same naira amount on each number.', 'select:percent,flat'],
        'numbers.usa.markup_value' => ['float',  'Pricing', 'USA Server 1 profit', 'e.g. 35 for 35 percent, or 500 for ₦500 on each number. Change this too when you change the type.', 'number'],
        'numbers.usa2.markup_mode'  => ['string', 'Pricing', 'USA Server 2 profit type', 'percent: added to the cost. flat: the same naira amount on each number.', 'select:percent,flat'],
        'numbers.usa2.markup_value' => ['float',  'Pricing', 'USA Server 2 profit', 'e.g. 35 for 35 percent, or 500 for ₦500 on each number. Change this too when you change the type.', 'number'],
        'numbers.usa3.markup_mode'  => ['string', 'Pricing', 'USA Server 3 profit type', 'percent: added to the cost. flat: the same naira amount on each number.', 'select:percent,flat'],
        'numbers.usa3.markup_value' => ['float',  'Pricing', 'USA Server 3 profit', 'e.g. 35 for 35 percent, or 500 for ₦500 on each number. Change this too when you change the type.', 'number'],
        'numbers.global.markup_mode'  => ['string', 'Pricing', 'All countries profit type', 'percent: added to the cost. flat: the same naira amount on each number.', 'select:percent,flat'],
        'numbers.global.markup_value' => ['float',  'Pricing', 'All countries profit', 'e.g. 35 for 35 percent, or 500 for ₦500 on each number. Change this too when you change the type.', 'number'],
        'numbers.global2.markup_mode'  => ['string', 'Pricing', 'All countries 2 profit type', 'percent: added to the cost. flat: the same naira amount on each number.', 'select:percent,flat'],
        'numbers.global2.markup_value' => ['float',  'Pricing', 'All countries 2 profit', 'e.g. 35 for 35 percent, or 500 for ₦500 on each number. Change this too when you change the type.', 'number'],

        // ── Wallet ────────────────────────────────────────────────────
        'wallet.min_topup'           => ['float',  'Wallet', 'Minimum top-up', 'Smallest amount a customer can add.', 'number'],
        'wallet.max_topup'           => ['float',  'Wallet', 'Maximum top-up', 'Largest amount in one top-up.', 'number'],
        'numbers.min_wallet_balance' => ['float',  'Wallet', 'Minimum balance to buy', 'Balance required before a purchase is allowed.', 'number'],

        // ── Numbers ───────────────────────────────────────────────────
        'numbers.cancel_lock'        => ['int',    'Numbers', 'Cancel lock (seconds)', 'How long before a waiting number can be cancelled.', 'number'],
        'numbers.max_active_per_user'=> ['int',    'Numbers', 'Max active per user', 'How many waiting numbers a customer may hold.', 'number'],
        'numbers.usa.enabled'        => ['bool',   'Numbers', 'USA Server 1', 'Show USA Server 1 to customers.', 'toggle'],
        'numbers.usa2.enabled'       => ['bool',   'Numbers', 'USA Server 2', 'It shows to customers when this is on, the address and key are saved, and numbers-server2.sql has been run.', 'toggle'],
        'numbers.usa2.api_base'      => ['string', 'Numbers', 'USA Server 2 address', 'The API address from your supplier. Must start with https://', 'text'],
        'numbers.usa2.api_key'       => ['secret', 'Numbers', 'USA Server 2 key', 'The API key from your supplier. Never shown to customers.', 'secret'],
        'numbers.usa3.enabled'       => ['bool',   'Numbers', 'USA Server 3', 'It shows to customers when this is on, the address and key are saved, and numbers-server2.sql has been run.', 'toggle'],
        'numbers.usa3.api_base'      => ['string', 'Numbers', 'USA Server 3 address', 'The API address from your supplier. Must start with https://', 'text'],
        'numbers.usa3.api_key'       => ['secret', 'Numbers', 'USA Server 3 key', 'The API key from your supplier. Never shown to customers.', 'secret'],
        'numbers.global2.enabled'    => ['bool',   'Numbers', 'All countries 2', 'It shows to customers when this is on, the address and key are saved, and numbers-server2.sql has been run.', 'toggle'],
        'numbers.global2.api_base'   => ['string', 'Numbers', 'All countries 2 address', 'The API address from your supplier. Must start with https://', 'text'],
        'numbers.global2.api_key'    => ['secret', 'Numbers', 'All countries 2 key', 'The API key from your supplier. Never shown to customers.', 'secret'],
        'numbers.global.enabled'     => ['bool',   'Numbers', 'All countries', 'Show the All countries server to customers.', 'toggle'],

        // ── Payments ──────────────────────────────────────────────────
        'payment.provider'           => ['string', 'Payments', 'Online payments go through', 'Both lets customers choose. One without a saved key is not shown to them.', 'select:webbliss,swiftkash,both'],
        'payment.gateway_name'       => ['string', 'Payments', 'WebBlissPay name', 'What customers see on the wallet page.', 'text'],
        'payment.swiftkash_name'     => ['string', 'Payments', 'SwiftKash name', 'What customers see on the wallet page.', 'text'],
        'payment.deposits_enabled'   => ['bool',   'Payments', 'Deposits enabled', 'Allow customers to add funds.', 'toggle'],
        'payment.method_card'        => ['bool',   'Payments', 'Card payments', 'Accept debit/credit cards.', 'toggle'],
        'payment.method_transfer'    => ['bool',   'Payments', 'Bank transfer', 'Accept bank transfers.', 'toggle'],
        'payment.method_ussd'        => ['bool',   'Payments', 'USSD', 'Accept USSD payments.', 'toggle'],
        'payment.fee_percent'        => ['float',  'Payments', 'Processing fee (%)', 'Optional fee added to top-ups. 0 for none.', 'number'],
        'payment.min_topup_note'     => ['string', 'Payments', 'Deposit note', 'A short line shown under the deposit form.', 'text'],

        // ── Theme (look & feel) ───────────────────────────────────────
        'theme.primary'              => ['string', 'Theme', 'Primary color', 'Links and the brand mark. Hex, e.g. #D91F2C.', 'color'],
        'theme.accent'              => ['string', 'Theme', 'Button color', 'All buttons use this color. Hex.', 'color'],
        'theme.font'                => ['string', 'Theme', 'Font family', 'The main UI font.', 'select:Bricolage Grotesque,Inter,Poppins,Manrope,DM Sans,Sora,Outfit,Plus Jakarta Sans'],
        'theme.font_scale'          => ['string', 'Theme', 'Font size', 'Overall text size.', 'select:small,normal,large'],
        'theme.radius'              => ['string', 'Theme', 'Corner rounding', 'How round cards and buttons are.', 'select:tight,normal,round'],

        // ── Gateways (API keys & URLs) ────────────────────────────────
        'gateway.webbliss_base'      => ['string', 'Gateways', 'WebBlissPay base URL', 'e.g. https://webblisspay.com/api/v1', 'text'],
        'gateway.webbliss_secret'    => ['secret', 'Gateways', 'WebBlissPay secret key', 'Used for checkout, virtual accounts and webhook signing.', 'secret'],
        'gateway.swiftkash_secret'   => ['secret', 'Gateways', 'SwiftKash secret key', 'Starts with sk_live_. Do not paste the public key here.', 'secret'],
        'gateway.swiftkash_webhook_secret' => ['secret', 'Gateways', 'SwiftKash webhook secret', 'Proves that payment messages really come from SwiftKash.', 'secret'],
        'gateway.swiftkash_api_base' => ['string', 'Gateways', 'SwiftKash address', 'Leave it as it is, unless SwiftKash gives you a new one.', 'text'],
        'gateway.paymentpoint_base'  => ['string', 'Gateways', 'PaymentPoint base URL', 'e.g. https://api.paymentpoint.co', 'text'],
        'gateway.paymentpoint_token' => ['secret', 'Gateways', 'PaymentPoint token', 'Bearer token.', 'secret'],
        'gateway.paymentpoint_key'   => ['secret', 'Gateways', 'PaymentPoint API key', 'The api-key header value.', 'secret'],
        'gateway.paymentpoint_secret'=> ['secret', 'Gateways', 'PaymentPoint webhook secret', 'For verifying webhook signatures.', 'secret'],

        // ── Numbers API ───────────────────────────────────────────────
        'gateway.numbers_key'        => ['secret', 'Gateways', 'Numbers API key', 'The key from your numbers provider. Never shown to customers.', 'secret'],
        'gateway.numbers_usa_base'   => ['string', 'Gateways', 'Numbers USA base URL', 'USA pool endpoint.', 'text'],
        'gateway.numbers_global_base'=> ['string', 'Gateways', 'Numbers global base URL', 'All-countries endpoint.', 'text'],
        'gateway.shopvia_key'        => ['secret', 'Gateways', 'Accounts API key', 'External account-store provider key.', 'secret'],
        'gateway.shopvia_base'       => ['string', 'Gateways', 'Accounts API base URL', 'Provider API base.', 'text'],
        'shopvia.rate'               => ['float',  'Gateways', 'Accounts price rate', 'Multiply the provider price by this to get local currency.', 'number'],
        'shopvia.markup_mode'        => ['string', 'Gateways', 'Accounts markup mode', 'percent or flat.', 'select:percent,flat'],
        'shopvia.markup_value'       => ['float',  'Gateways', 'Accounts markup value', 'Percent (e.g. 35) or flat amount.', 'number'],

        // ── Telegram Stars & Premium ──────────────────────────────────
        'telegram.enabled'           => ['bool',   'Telegram', 'Telegram shop open', 'Sell Stars and Premium. Turn off to stop new orders.', 'toggle'],
        'telegram.api_base'          => ['string', 'Telegram', 'API base URL', 'The provider endpoint. Must start with https://', 'text'],
        'telegram.api_key'           => ['secret', 'Telegram', 'API key', 'Your provider key. Never shown to customers.', 'secret'],
        'telegram.markup_mode'       => ['string', 'Telegram', 'Profit type', 'percent: added to the cost. flat: the same naira amount on every order.', 'select:percent,flat'],
        'telegram.markup_value'      => ['float',  'Telegram', 'Profit value', 'e.g. 35 for 35 percent, or 500 for ₦500 flat. Change this too when you change the type.', 'number'],
        'telegram.usd_rate'          => ['float',  'Telegram', 'USD rate for Telegram', '0 = use the main USD rate from the Currency tab.', 'number'],

        // ── Followers, likes & views ─────────────────────────────────
        'followers.enabled'          => ['bool',   'Followers', 'Followers shop open', 'Sell followers, likes and views. Turn off to stop new orders.', 'toggle'],
        'followers.api_base'         => ['string', 'Followers', 'API URL', 'The full provider address. Must start with https://', 'text'],
        'followers.api_key'          => ['secret', 'Followers', 'API key', 'Your provider key. Never shown to customers.', 'secret'],
        'followers.markup_mode'      => ['string', 'Followers', 'Profit type', 'percent: added to the cost. flat: the same naira amount on every order.', 'select:percent,flat'],
        'followers.markup_value'     => ['float',  'Followers', 'Profit value', 'e.g. 35 for 35 percent, or 500 for ₦500 flat. Change this too when you change the type.', 'number'],
        'followers.rate'             => ['float',  'Followers', 'Exchange rate', '0 = automatic: naira stays as it is, dollars use the main USD rate. For any other currency, type how many naira one unit is worth.', 'number'],
        'followers.notes'            => ['string', 'Followers', 'Service descriptions', 'Start each one with # and the category, service name or service number. Write the text under it. Use # all for every other service.', 'textarea'],
        'followers.ig_user_id'       => ['string', 'Followers', 'Instagram account ID', 'Optional, to check that an Instagram account is real. The number of your own business account, not the username.', 'text'],
        'followers.ig_token'         => ['secret', 'Followers', 'Instagram access token', 'Optional. From your own Meta developer app. Never shown to customers.', 'secret'],

        // ── AI Playground ─────────────────────────────────────────────
        'playground.enabled'         => ['bool',   'Playground', 'Playground open', 'Pictures, background removal and text to voice. Turn off to stop new ones.', 'toggle'],
        'playground.api_base'        => ['string', 'Playground', 'API URL', 'The provider address. Must start with https://', 'text'],
        'playground.api_key'         => ['secret', 'Playground', 'API key', 'Your provider key. Never shown to customers.', 'secret'],
        'playground.markup_mode'     => ['string', 'Playground', 'Profit type', 'flat: the same naira amount each time. percent: added to the cost.', 'select:flat,percent'],
        'playground.markup_value'    => ['float',  'Playground', 'Profit value', 'e.g. 50 for ₦50 flat, or 300 for 300 percent. Change this too when you change the type.', 'number'],
        'playground.model_image'     => ['string', 'Playground', 'Picture model', 'Provider model name. Leave blank to hide this tool.', 'text'],
        'playground.cost_image'      => ['float',  'Playground', 'Picture cost (USD)', 'What the provider charges you for one picture.', 'number'],
        'playground.model_image_hd'  => ['string', 'Playground', 'Better picture model', 'Used when the customer picks Better quality. Blank hides the choice.', 'text'],
        'playground.cost_image_hd'   => ['float',  'Playground', 'Better picture cost (USD)', 'What the provider charges you for one better picture.', 'number'],
        'playground.model_background' => ['string', 'Playground', 'Background model', 'Provider model name. Leave blank to hide this tool.', 'text'],
        'playground.cost_background' => ['float',  'Playground', 'Background cost (USD)', 'What the provider charges you for one photo.', 'number'],
        'playground.model_voice'     => ['string', 'Playground', 'Voice model', 'Provider model name. Leave blank to hide this tool.', 'text'],
        'playground.cost_voice'      => ['float',  'Playground', 'Voice cost (USD)', 'What the provider charges you for 1,000 letters.', 'number'],
        'playground.model_voice_hd'  => ['string', 'Playground', 'Natural voice model', 'Used when the customer picks Natural. Blank hides the choice.', 'text'],
        'playground.cost_voice_hd'   => ['float',  'Playground', 'Natural voice cost (USD)', 'What the provider charges you for 1,000 letters.', 'number'],
        'playground.model_video'     => ['string', 'Playground', 'Video model', 'Picture to video. Leave blank to hide this tool.', 'text'],
        'playground.cost_video'      => ['float',  'Playground', 'Video cost (USD)', 'What the provider charges you for one video.', 'number'],
        'playground.file_hosts'      => ['string', 'Playground', 'File address', 'Where the provider keeps finished files. Finished work is only downloaded from here.', 'text'],

        // ── Proxies ───────────────────────────────────────────────────
        'proxies.enabled'            => ['bool',   'Proxies', 'Proxies open', 'Turn off to stop new orders. Customers can still open the ones they bought.', 'toggle'],
        'proxies.api_base'           => ['string', 'Proxies', 'API URL', 'The provider address. Must start with https://', 'text'],
        'proxies.api_key'            => ['secret', 'Proxies', 'API key', 'The token from your partner page. Never shown to customers.', 'secret'],
        'proxies.markup_mode'        => ['string', 'Proxies', 'Profit type', 'percent: added to the cost. flat: the same naira amount on each proxy.', 'select:percent,flat'],
        'proxies.markup_value'       => ['float',  'Proxies', 'Profit value', 'e.g. 30 for 30 percent, or 500 for ₦500 on each proxy. Change this too when you change the type.', 'number'],
        'proxies.hide_words'         => ['string', 'Proxies', 'Names to hide', 'Company names to take out of the product names, with commas between them.', 'textarea'],

        // ── Announcement popup ────────────────────────────────────────
        'popup.enabled'              => ['bool',   'Popup', 'Show popup', 'Display an announcement popup to users.', 'toggle'],
        'popup.title'                => ['string', 'Popup', 'Popup title', 'Heading of the popup.', 'text'],
        'popup.body'                 => ['string', 'Popup', 'Popup message', 'The announcement text.', 'textarea'],
        'popup.button_text'          => ['string', 'Popup', 'Button label', 'e.g. Got it, Learn more.', 'text'],
        'popup.button_url'           => ['string', 'Popup', 'Button link', 'Optional URL the button opens. Leave blank to just dismiss.', 'text'],
        'popup.version'              => ['string', 'Popup', 'Version tag', 'Change this (e.g. to a date) to re-show the popup to everyone who dismissed it.', 'text'],

        // ── Support ───────────────────────────────────────────────────
        'support.whatsapp'           => ['string', 'Support', 'WhatsApp number', 'Full number with country code, e.g. 2348012345678.', 'text'],
        'support.email'              => ['string', 'Support', 'Support email', 'Where customers can reach you.', 'text'],
        'support.telegram'           => ['string', 'Support', 'Telegram handle/link', 'e.g. @yoursupport or a t.me link.', 'text'],
        'support.group'              => ['string', 'Support', 'Group link', 'WhatsApp/Telegram group link shown across the app.', 'text'],
        'support.group_label'        => ['string', 'Support', 'Group button label', 'e.g. Join our WhatsApp group.', 'text'],
        'popup.group_enabled'        => ['bool',   'Support', 'Show group popup', 'Pop up the group invite once per visit.', 'toggle'],
        'popup.group_title'          => ['string', 'Support', 'Group popup title', 'e.g. Join our community.', 'text'],
        'popup.group_body'           => ['string', 'Support', 'Group popup message', 'Short line inviting users to the group.', 'textarea'],
        'support.hours'              => ['string', 'Support', 'Support hours', 'e.g. 24/7 or Mon–Fri, 9am–6pm.', 'text'],
        'support.message'            => ['string', 'Support', 'Support blurb', 'A short line shown on the contact page.', 'text'],

        // ── Referral ──────────────────────────────────────────────────
        'referral.enabled'           => ['bool',   'Referral', 'Referral program on', 'Pay commission when referred users spend.', 'toggle'],
        'referral.threshold'         => ['float',  'Referral', 'Spend threshold', 'How much a referred user must spend before their referrer earns.', 'number'],
        'referral.mode'              => ['string', 'Referral', 'Commission mode', 'Percent of the threshold, or a flat amount.', 'select:percent,flat'],
        'referral.value'             => ['float',  'Referral', 'Commission value', 'Percent (e.g. 2) or a flat amount, per mode.', 'number'],

        // ── Access ────────────────────────────────────────────────────
        'site.registration_open'     => ['bool',   'Access', 'Registration open', 'Allow new sign-ups.', 'toggle'],
        'site.maintenance'           => ['bool',   'Access', 'Maintenance mode', 'Show a maintenance notice to customers.', 'toggle'],
        'store.maintenance'          => ['bool',   'Access', 'Account store maintenance', 'Close just the account store — numbers stay open.', 'toggle'],
    ];

    public function edit()
    {
        $current = DB::table('settings')->pluck('value', 'key');

        // Group the schema for the tabbed view.
        $groups = [];
        foreach (self::SCHEMA as $key => [$type, $group, $label, $hint, $input]) {
            // Never echo a stored secret back to the browser — only whether it
            // is set. The field renders empty with a "leave blank to keep" hint.
            $value = $type === 'secret'
                ? ''
                : $this->cast($current[$key] ?? $this->liveValue($key), $type);

            $groups[$group][] = [
                'key'    => $key,
                'type'   => $type,
                'label'  => $label,
                'hint'   => $hint,
                'input'  => $input,
                'value'  => $value,
                'is_set' => $type === 'secret' && (
                    filled($current[$key] ?? null) || $this->gatewayHasValue($key)
                ),
            ];
        }

        return view('admin.settings.index', [
            'groups'  => $groups,
            'gateway' => [
                'base'      => (string) \App\Support\Gateway::webblissBase(),
                'has_secret'=> filled(\App\Support\Gateway::webblissSecret()),
                'webhook'   => rtrim((string) config('app.url'), '/') . '/api/wallet/webhook',
            ],
            'swiftkash' => [
                'ready'   => SwiftKash::ready(),
                'signed'  => SwiftKash::webhookSecret() !== '',
                'webhook' => rtrim((string) config('app.url'), '/') . '/api/wallet/swiftkash',
            ],
            'telegram' => [
                'connected' => TelegramApi::base() !== '' && TelegramApi::key() !== '',
                // Last known costs in USD, from the cache only: this page never waits for the provider.
                'costs'     => collect(Cache::get('telegram:services') ?: [])->map(fn ($s) => $s['rate'] / 1000)->all(),
                'symbol'    => (string) ($current['numbers.currency.symbol'] ?? '') ?: (string) config('services.numbers.currency.symbol', '₦'),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $now    = DB::table('settings')->pluck('value', 'key');
        $change = [];   // key => the new text to store
        $wrong  = [];   // field => message

        foreach (self::SCHEMA as $key => [$type, $group, $label, $hint, $input]) {
            $field = $this->field($key);

            // The page sends only what was changed. Anything else is left alone.
            // A switch that was changed always sends a 0 or a 1.
            if (! $request->exists($field)) {
                continue;
            }

            $raw = $request->input($field);
            $raw = is_scalar($raw) ? trim((string) $raw) : '';

            if ($type === 'secret') {
                // A blank key means "keep the one that is saved".
                if ($raw !== '' && $key === 'gateway.swiftkash_secret' && ($problem = SwiftKash::keyProblem($raw))) {
                    $wrong[$field] = $problem;
                } elseif ($raw !== '') {
                    $change[$key] = $raw;
                }
                continue;
            }

            if ($type === 'bool') {
                $change[$key] = filter_var($raw, FILTER_VALIDATE_BOOL) ? '1' : '0';
                continue;
            }

            if ($type === 'int' || $type === 'float') {
                $number = str_replace([',', ' '], '', $raw);
                if (! preg_match($type === 'int' ? '/^\d{1,9}$/' : '/^(\d{1,12}(\.\d{1,8})?|\.\d{1,8})$/', $number) || ($key === 'numbers.currency.decimals' && (int) $number > 4)) {
                    $wrong[$field] = $key === 'numbers.currency.decimals' ? __('Type a number from 0 to 4.') : ($type === 'int' ? __('Type a whole number, 0 or more.') : __('Type a number, 0 or more.'));
                    continue;
                }
                $change[$key] = $number;
                continue;
            }

            // A list or colour that was never chosen stays that way.
            if ($raw === '' && ($input === 'color' || str_starts_with($input, 'select:'))) {
                continue;
            }

            if (str_starts_with($input, 'select:') && $raw !== (string) ($now[$key] ?? '') && ! in_array($raw, explode(',', substr($input, 7)), true)) {
                $wrong[$field] = __('Choose one from the list.');
                continue;
            }

            if ($input === 'color' && ! preg_match('/^#[0-9a-fA-F]{6}$/', $raw)) {
                $wrong[$field] = __('Type a colour like #D24417.');
                continue;
            }

            if (str_ends_with($key, 'api_base') && $raw !== '' && ! preg_match('~^https://[^\s/]+~i', $raw)) {
                $wrong[$field] = __('The address must start with https://');
                continue;
            }

            $change[$key] = $raw;
        }

        // A server's profit type and amount belong together. Saving one keeps the other as the page
        // showed it, so a later change of the general profit can never turn ₦500 into 500 percent.
        foreach (['usa', 'usa2', 'usa3', 'global', 'global2'] as $server) {
            $pair = ["numbers.$server.markup_mode", "numbers.$server.markup_value"];
            if (array_intersect($pair, array_keys($change))) {
                foreach ($pair as $key) {
                    $keep = (string) ($now[$key] ?? '') !== '' ? (string) $now[$key] : (string) $this->liveValue($key);
                    if (! isset($change[$key]) && $keep !== '') {   // an empty amount would be read as no profit
                        $change[$key] = $keep;
                    }
                }
            }
        }

        // One wrong box: save nothing, so the site never runs on half of a change.
        if ($wrong !== []) {
            $secrets = array_map(fn ($k) => $this->field($k), array_keys(array_filter(self::SCHEMA, fn ($s) => $s[0] === 'secret')));

            return back()->withErrors($wrong)->withInput($request->except([...$secrets, '_token', '_method']));
        }

        DB::transaction(function () use ($change) {
            $saved = DB::table('settings')->whereIn('key', array_keys($change))->get(['key', 'value', 'type'])->keyBy('key');
            $now   = now();

            foreach ($change as $key => $value) {
                [$type, $group, $label, $hint] = self::SCHEMA[$key];
                $type = $type === 'secret' ? 'string' : $type;   // keys are stored as plain text
                $old  = $saved[$key] ?? null;

                if ($old && (string) $old->value === $value && $old->type === $type) {
                    continue;
                }

                $row = ['value' => $value, 'type' => $type, 'group' => $group, 'label' => $label, 'hint' => $hint, 'updated_at' => $now];
                $old ? DB::table('settings')->where('key', $key)->update($row)
                     : DB::table('settings')->insert($row + ['key' => $key, 'created_at' => $now]);
            }
        });

        // The whole site reads settings through a 5-minute cache: clear it so the change is live now.
        // A new key or address for a shop should be tried at once too.
        foreach (['settings', 'telegram:services', 'telegram:down', 'grow:services', 'grow:currency', 'grow:down', 'grow:igdown', 'play:down', 'proxies:down', 'proxies:cats', 'numbers:usa2:catalogue', 'numbers:usa2:catalogue:last', 'numbers:usa2:table', 'numbers:usa3:table', 'numbers:usa3:catalogue', 'numbers:usa3:catalogue:last', 'numbers:global2:table', 'numbers:global2:countries', 'numbers:global2:countries:last'] as $name) {
            Cache::forget($name);
        }

        return back()->with('status', __('Settings saved.'));
    }

    /**
     * Reveal a single secret's stored value on demand (admin-only). Keeps
     * secrets out of the page HTML by default while letting an admin view one
     * when they need to check it. Only keys marked 'secret' in the schema can
     * be revealed.
     */
    public function reveal(Request $request)
    {
        $key = (string) $request->query('key');

        $meta = self::SCHEMA[$key] ?? null;
        if (! $meta || ($meta[0] ?? null) !== 'secret') {
            abort(404);
        }

        // Prefer the DB value; for gateway keys fall back to the effective
        // value the app actually uses (which may come from .env), so an admin
        // can verify what's live even when it isn't stored in settings.
        $value = DB::table('settings')->where('key', $key)->value('value');

        if (($value === null || $value === '')) {
            $value = match ($key) {
                'gateway.webbliss_secret'     => \App\Support\Gateway::webblissSecret(),
                'gateway.paymentpoint_token'  => \App\Support\Gateway::paymentPointToken(),
                'gateway.paymentpoint_key'    => \App\Support\Gateway::paymentPointKey(),
                'gateway.paymentpoint_secret' => \App\Support\Gateway::paymentPointSecret(),
                'gateway.numbers_key'         => \App\Support\Gateway::numbersKey(),
                'gateway.shopvia_key'         => \App\Support\Gateway::shopviaKey(),
                'telegram.api_key'            => TelegramApi::key(),
                'followers.api_key'           => GrowApi::key(),
                'playground.api_key'          => PlayApi::key(),
                default                       => '',
            };
        }

        return response()->json([
            'value'  => (string) $value,
            'source' => DB::table('settings')->where('key', $key)->value('value') ? 'settings' : (($value ?? '') !== '' ? 'env' : 'unset'),
        ]);
    }

    /** Does a gateway secret have an effective value (DB or .env)? */
    private function gatewayHasValue(string $key): bool
    {
        $v = match ($key) {
            'gateway.webbliss_secret'     => \App\Support\Gateway::webblissSecret(),
            'gateway.paymentpoint_token'  => \App\Support\Gateway::paymentPointToken(),
            'gateway.paymentpoint_key'    => \App\Support\Gateway::paymentPointKey(),
            'gateway.paymentpoint_secret' => \App\Support\Gateway::paymentPointSecret(),
            'gateway.numbers_key'         => \App\Support\Gateway::numbersKey(),
            'gateway.shopvia_key'         => \App\Support\Gateway::shopviaKey(),
            'telegram.api_key'            => TelegramApi::key(),
            'followers.api_key'           => GrowApi::key(),
            'playground.api_key'          => PlayApi::key(),
            default                       => '',
        };
        return trim((string) $v) !== '';
    }

    /**
     * What the site really uses for a shop setting that was never saved here.
     * Without this the form would show 0 / off, and the next save would make
     * that real: no profit, and the shop closed.
     */
    private function liveValue(string $key): ?string
    {
        // A server without its own profit shows the general one, because that is what it uses.
        if (preg_match('/^numbers\.(?:usa|usa2|usa3|global|global2)\.markup_(mode|value)$/', $key, $m)) {
            $general = DB::table('settings')->where('key', 'numbers.markup.' . $m[1])->value('value');

            return (string) ($general ?? '') !== '' ? (string) $general : (string) config('services.numbers.markup.' . $m[1]);
        }

        return match ($key) {
            'telegram.enabled'      => TelegramApi::enabled() ? '1' : '0',
            'telegram.api_base'     => TelegramApi::base(),
            'telegram.markup_mode'  => TelegramShop::markupMode(),
            'telegram.markup_value' => (string) TelegramShop::markupValue(),
            'followers.enabled'      => GrowApi::enabled() ? '1' : '0',
            'proxies.enabled'         => '1',
            'payment.provider'        => 'webbliss',
            'payment.swiftkash_name'  => 'SwiftKash',
            'gateway.swiftkash_api_base' => SwiftKash::BASE,
            'numbers.usa2.enabled'    => '1',
            'numbers.usa3.enabled'    => '1',
            'numbers.global2.enabled' => '1',
            'playground.enabled'      => PlayApi::enabled() ? '1' : '0',
            'playground.markup_mode'  => PlayShop::markupMode(),
            'playground.markup_value' => (string) PlayShop::markupValue(),
            'followers.markup_mode'  => GrowShop::markupMode(),
            'followers.markup_value' => (string) GrowShop::markupValue(),
            'telegram.usd_rate'     => (string) (float) config('services.telegram_shop.usd_rate'),
            default                 => null,
        };
    }

    /** Dots do not work in form names, so they become underscores. */
    private function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    private function cast(?string $value, string $type): mixed
    {
        return match ($type) {
            'int'   => (int) $value,
            'float' => (float) $value,
            'bool'  => filter_var($value, FILTER_VALIDATE_BOOL),
            default => (string) ($value ?? ''),
        };
    }
}