{{-- Stock fields, used for a new product and for adding more --}}
<label class="sv-f w"><span>{{ __('How are they laid out?') }}</span>
    <select name="delimiter">
        <option value="line" @selected($v('delimiter', 'line') === 'line')>{{ __('One on each line') }}</option>
        <option value="blank" @selected($v('delimiter', 'line') === 'blank')>{{ __('In blocks, with an empty line between') }}</option>
        <option value="comma" @selected($v('delimiter', 'line') === 'comma')>{{ __('CSV rows') }}</option>
    </select></label>
<label class="sv-f w"><span>{{ __('Accounts or codes') }}</span><textarea name="paste" class="is-code" spellcheck="false" autocapitalize="off" autocomplete="off" placeholder="{{ __('Paste them here') }}">{{ $v('paste', '') }}</textarea><small>{{ __('Only the buyer and our checking team can see these.') }}</small></label>
<label class="sv-f w"><span>{{ __('Or choose a file') }} <i>.txt, .csv</i></span><input type="file" name="file" accept=".txt,.csv"></label>
<label class="sv-tick w"><input type="checkbox" name="own" value="1" required><span>{{ __('I created these accounts or own these codes. They are not hacked, stolen or anyone else\'s, and I have not sold them anywhere.') }}</span></label>