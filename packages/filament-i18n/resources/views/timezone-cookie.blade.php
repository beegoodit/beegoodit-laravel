{{-- Keeps the browser's time zone in a cookie, for users on automatic (filament-i18n). --}}
<script>
    (function () {
        try {
            var timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
            var name = @js(\BeegoodIT\FilamentI18n\I18nHelper::TIMEZONE_COOKIE);

            if (timezone && document.cookie.indexOf(name + '=' + encodeURIComponent(timezone)) === -1) {
                document.cookie = name + '=' + encodeURIComponent(timezone) + '; path=/; max-age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
            }
        } catch (error) {}
    })();
</script>
