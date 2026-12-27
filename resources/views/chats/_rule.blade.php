{{-- Shown to a seller once, before they can chat. Needs $seller with chat_rules_at. --}}
@if ($seller && $seller->status === 'approved' && ! $seller->chat_rules_at)
<dialog class="sv sv-dlg" id="chat-rule" aria-labelledby="chat-rule-h" style="max-width:440px">
    <form method="POST" action="{{ route('chats.rules') }}">
        @csrf
        <div class="sv-body">
            <h3 id="chat-rule-h" style="font-size:20px;margin-top:4px">{{ __('Keep every chat here') }}</h3>
            <p style="margin-top:6px;color:var(--muted)">{{ __('Buyers can now message you on this site. This keeps you and them safe, because our team can see what was agreed.') }}</p>
            <ul style="display:grid;gap:12px;margin-top:18px">
                <li><b>{{ __('Never ask a buyer to use WhatsApp, Telegram or any other app.') }}</b></li>
                <li><b>{{ __('Never share or ask for a phone number, email or social media name.') }}</b></li>
                <li><b>{{ __('Never ask to be paid outside this site.') }}</b></li>
            </ul>
            <p class="sv-no" style="margin-top:18px!important">{{ __('Messages like these are stopped and our team sees them. If you keep trying, your shop is closed.') }}</p>
        </div>
        <footer><button type="submit" class="sv-go">{{ __('I understand') }}</button></footer>
    </form>
</dialog>
<script>
(function () {
    var d = document.getElementById('chat-rule');
    d.addEventListener('cancel', function (e) { e.preventDefault(); });
    d.showModal();
})();
</script>
@endif