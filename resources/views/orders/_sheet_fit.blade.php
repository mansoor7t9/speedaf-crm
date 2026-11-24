{{-- Sheet table fills the screen down to the bottom; only the table scrolls, not the whole page. --}}
<script>
(function () {
    function fit() {
        var el = document.querySelector('.sheet-wrap');
        if (!el) return;
        var top = el.getBoundingClientRect().top + window.scrollY;
        var h = window.innerHeight - (top - window.scrollY) - 74;   // room for "Showing x of y" + pagination
        el.style.height = Math.max(h, 260) + 'px';
        // whatever is still below the table (pagination row, page padding) must fit too: no page scroll
        var extra = document.documentElement.scrollHeight - window.innerHeight;
        if (extra > 0) el.style.height = Math.max(h - extra, 260) + 'px';
    }
    window.sheetFit = fit;
    window.addEventListener('resize', fit);
    document.addEventListener('DOMContentLoaded', fit);
    window.addEventListener('load', fit);
    fit();
    setTimeout(fit, 300);
    // results are swapped in by ajax (tabs, filters, pagination): re-fit after every swap
    var t = null;
    new MutationObserver(function () { clearTimeout(t); t = setTimeout(fit, 60); })
        .observe(document.body, { childList: true, subtree: true });
})();
</script>
