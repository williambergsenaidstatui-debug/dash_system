<script>
    // Apply the saved theme before styles paint; storage may be unavailable in private contexts.
    try {
        document.documentElement.dataset.theme = localStorage.getItem('dash-theme') === 'dark' ? 'dark' : 'light';
    } catch (_) {
        document.documentElement.dataset.theme = 'light';
    }
</script>
