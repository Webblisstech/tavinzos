<?php

namespace App\Support;

/**
 * Keeps buyers and sellers on the site.
 *
 * Finds phone and bank account numbers, email addresses, links, invitations to
 * WhatsApp, Telegram and other apps, and requests to pay outside. Talking about a
 * product ("does this work on WhatsApp?") is allowed; moving the chat there is not.
 */
final class ContactGuard
{
    private const DIGITS = ['zero' => 0, 'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9];

    /** Apps for chatting, also when written with dots or spaces: w.h.a.t.s a p p */
    private const APPS = '(?:w\W{0,2}h\W{0,2}a\W{0,2}t\W{0,2}s\W{0,2}a\W{0,2}p\W{0,2}p?|wh?ats?\s?app?|watsap|tele\s?gram|signal|discord|viber|imo|wechat)\b';

    private const SOCIAL = '(?:insta(?:gram)?|ig|facebook|fb|messenger|tik\s?tok|snap(?:chat)?|twitter)\b';

    private const INVITES = '~(?<![\w\'’])(?:wa\.me|t\.me|m\.me|ig\.me|(?:chat\.|api\.)?whatsapp\.com|telegram\.(?:me|org|dog)|discord\.gg|discord\.com/invite|signal\.(?:me|group)|snapchat\.com/add)\b~u';

    /**
     * @param  bool  $listing  a product text: ordinary web links are fine there, contact details are not
     * @return string|null  number, email, link, app or pay; null when the text is fine
     */
    public static function check(string $text, bool $listing = false): ?string
    {
        $t = self::plain($text);

        if (preg_match(self::INVITES, $t)) {
            return 'app';
        }
        if (self::hasNumber($t)) {
            return 'number';
        }
        if (preg_match('~[a-z0-9._%+-]+\s?(?:@|\(at\)|\[at\])\s?[a-z0-9-]+\s?(?:\.|\(dot\)|\[dot\])\s?[a-z]{2,}~u', $t)
            || preg_match('~\b(?:at|@)\s+(?:gmail|yahoo|outlook|hotmail|icloud|proton\w*)\s*(?:\.|dot)?\s*(?:com|me)\b~u', $t)) {
            return 'email';
        }

        $app    = self::APPS;
        $social = self::SOCIAL;
        $verb   = '\b(?:chat|message|msg|text|dm|call|reach|contact|add|follow|join|inbox|write|continue|move|talk|hit|ping|meet|holla|buzz)\b';

        foreach ([
            "~{$verb}(?:\W+\w+){0,5}?\W+{$app}~u",                                  // chat me on whatsapp
            "~\b(?:you|u|i|am|i'm|we)\s+(?:(?:on|have|dey|got)\s+(?:(?:a|an|any|ur|your)\s+)?|use\s+){$app}~u", // are you on telegram
            "~\b(?:my|your|ur|our)\s+{$app}(?!\s+(?:account|acct|login|number\s+(?:is\s+)?not))~u", // my whatsapp
            "~{$app}\W+(?:me|us|only|pls|please|instead)\b~u",                      // whatsapp me
            "~\b(?:chat|message|msg|text|dm|reach|contact|add|follow|inbox|hit|write)\s+(?:me|us|my)\b(?:\W+\w+){0,4}?\W+{$social}~u", // dm me on ig
            '~\b(?:call|text|dm|ring|flash)\s+me\b~u',
            '~\b(?:my|your|ur|send|drop|share|give)\s+(?:me\s+)?(?:your\s+|ur\s+|my\s+)?(?:phone|mobile|cell|contact|digits)\b~u',
        ] as $rule) {
            if (preg_match($rule, $t)) {
                return 'app';
            }
        }

        if (preg_match('~\b(?:outside|off)\s+(?:of\s+)?(?:this\s+|the\s+)?(?:site|platform|website|app)\b~u', $t)
            || preg_match('~\b(?:pay|send|transfer)\b(?:\W+\w+){0,4}?\W+(?:directly|direct|(?:to\s+)?my\s+(?:bank|account|acct|opay|palmpay|kuda|moniepoint))\b~u', $t)) {
            return 'pay';
        }

        return ! $listing && self::hasLink($t) ? 'link' : null;
    }

    /** What the person sees when a message is stopped. */
    public static function explain(string $reason): string
    {
        return match ($reason) {
            'number' => __('Not sent. Phone and bank account numbers are not allowed in chat.'),
            'email'  => __('Not sent. Email addresses are not allowed in chat.'),
            'link'   => __('Not sent. Links to other sites are not allowed in chat.'),
            'pay'    => __('Not sent. All payments must stay on this site.'),
            default  => __('Not sent. Please keep the chat here, not on WhatsApp, Telegram or any other app.'),
        };
    }

    private static function plain(string $text): string
    {
        // Look-alike letters and digits, and invisible characters, are common ways around a filter.
        if (class_exists(\Normalizer::class)) {
            $text = \Normalizer::normalize($text, \Normalizer::FORM_KC) ?: $text;
        }
        $text = mb_strtolower(preg_replace('/[\x{200B}-\x{200F}\x{2060}\x{FEFF}\x{00AD}]/u', '', $text) ?? $text);

        return str_replace(['’', '`'], "'", $text);
    }

    private static function hasNumber(string $t): bool
    {
        $t = preg_replace('~\b(?:20\d\d[-/.]\d{1,2}[-/.]\d{1,2}|\d{1,2}[-/.]\d{1,2}[-/.]20\d\d)\b~', ' x ', $t);       // dates
        $t = preg_replace_callback('~\b(' . implode('|', array_keys(self::DIGITS)) . ')\b~', fn ($m) => (string) self::DIGITS[$m[1]], $t);

        preg_match_all('~(\+?)\d(?:[\s().\-_*/|]{0,3}\d){7,}~', $t, $found, PREG_SET_ORDER);
        foreach ($found as $f) {
            $length = strlen(preg_replace('/\D/', '', $f[0]));
            if ($length >= 10 || ($f[1] === '+' && $length >= 8)) {
                return true;
            }
        }

        return false;
    }

    private static function hasLink(string $t): bool
    {
        $home = preg_replace('/^www\./', '', mb_strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)));

        preg_match_all('~(?:https?://|www\.)([a-z0-9.-]+)|\b((?:[a-z0-9-]+\.)+[a-z]{2,12})/\S~u', $t, $found, PREG_SET_ORDER);
        foreach ($found as $f) {
            $host = preg_replace('/^www\./', '', $f[1] ?: $f[2]);
            if ($home === '' || ($host !== $home && ! str_ends_with($host, '.' . $home))) {
                return true;
            }
        }

        return false;
    }
}