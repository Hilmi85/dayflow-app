<script>
    (function () {
        try {
            var stored = localStorage.getItem('dayflow-theme');
            var preference = ['light', 'dark', 'system'].indexOf(stored) !== -1 ? stored : 'system';
            var dark = preference === 'dark' || (preference === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
        } catch (error) {
            // Keep the light default when browser storage is unavailable.
        }
    })();
</script>
