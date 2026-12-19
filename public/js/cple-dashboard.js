(() => {
    const root = document.querySelector('#cpDash');
    const find = selector => root.querySelector(selector);
    const form = find('form'), from = form.elements.date_from, to = form.elements.date_to;
    const today = find('[data-start]').dataset.start;
    const all = find('[name=range]');
    all.onclick = () => { from.disabled = to.disabled = true; };
    let marked = false;
    for (const btn of find('#cpPresets').children) {
        if (btn === all) {
            btn.classList.toggle('chosen', !from.value && !to.value);
            continue;
        }
        if (!marked && from.value === btn.dataset.start && to.value === today) {
            btn.classList.add('chosen');
            marked = true;
        }
        btn.onclick = () => {
            from.value = btn.dataset.start;
            to.value = today;
            to.min = from.value;
            form.requestSubmit();
        };
    }
    from.onchange = () => { to.min = from.value; };
    from.onchange();
    const metrics = find('#cpMetrics');
    const modes = [JSON.parse(metrics.dataset.air),JSON.parse(metrics.dataset.sea)];
    const fmt = n => Number(n).toLocaleString('en-US',{maximumFractionDigits:2});
    const keys = ['total','in_transit','delivered','revenue'];
    const names = ['Air & sea orders','Active orders','Delivered','Order value · PKR'];
    const icons = ['box-seam','truck','check2-circle','wallet2'];
    metrics.innerHTML = keys.map((k,i) => `<section class="cp-box"><i class="bi bi-${icons[i]}"></i>${names[i]}<strong>${fmt(+modes[0][k] + +modes[1][k])}</strong></section>`).join('');
    find('#cpModes').innerHTML = modes.map((m,i) => {
        const values = [+m.delivered,+m.in_transit,m.total-m.delivered-m.in_transit];
        const labels = ['Delivered','Active','Other'];
        return `<section class="cp-box"><div class="cp-line"><h2><i class="bi bi-${i?'water':'airplane'}"></i> ${i?'Sea':'Air'} freight</h2><b>${fmt(m.total)} orders</b></div>
        <div class="cp-track">${values.map(v=>`<span style="width:${100*v/(m.total||1)}%"></span>`).join('')}</div>
        <div class="cp-legend">${values.map((v,j)=>`<span>${labels[j]} <b>${fmt(v)}</b></span>`).join('')}</div>
        <footer>Order value <b>PKR ${fmt(m.revenue)}</b></footer></section>`;
    }).join('');
    const search = find('#cpRecent input');
    search.oninput = () => {
        const rows = [...root.querySelectorAll('tbody tr')];
        rows.forEach(row => row.hidden = !row.textContent.toLowerCase().includes(search.value.trim().toLowerCase()));
        find('#cpEmpty').hidden = rows.some(row => !row.hidden);
    };
    search.oninput();
    find('#cpCustomize').onclick = () => find('#cpOptions').hidden = !find('#cpOptions').hidden;
    root.querySelectorAll('[data-panel]').forEach(box => {
        const key = 'cple.'+box.dataset.panel;
        try { box.checked = localStorage.getItem(key) !== 'off'; } catch {}
        box.onchange = () => {
            find('#'+box.dataset.panel).hidden = !box.checked;
            try { localStorage.setItem(key,box.checked?'on':'off'); } catch {}
        };
        box.onchange();
    });
})();
