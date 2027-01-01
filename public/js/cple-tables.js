// Only store user-selected display settings. Never store names, tracking numbers or search text.
(() => {
    const pane = document.getElementById('originPane');
    if (!pane) return;
    const prefix = 'cple.'+document.body.dataset.cpUser+'.'+location.pathname+'.';
    const write = (key,data) => { try { localStorage.setItem(prefix+key,JSON.stringify(data));return true; } catch {return false;} };
    const read = key => { try {return JSON.parse(localStorage.getItem(prefix+key));} catch {return null;} };
    function enhance() {
        const form = pane.querySelector('form.filter-grid[method="GET" i]');
        if (form && !form.querySelector('.cp-saved')) {
            const bar = document.createElement('div');
            bar.className='cp-saved';
            bar.innerHTML='<button type="button">Save filters</button><button type="button">Restore</button><button type="button">Clear saved</button><span role="status"></span>';
            const [save,restore,clear,status] = bar.children;
            const fields = [...form.querySelectorAll('select[name],input[type=date][name]')].filter(f=>!f.multiple);
            if(fields.length) {
                form.append(bar);
                save.title='Save dates and dropdown selections on this device';
                save.onclick=()=>status.textContent=write('filters',Object.fromEntries(fields.map(f=>[f.name,f.value])))?'Dates and selections saved':'Storage unavailable';
                restore.onclick=()=>{
                    const data=read('filters');
                    if(!data){ status.textContent='No saved filters'; return; }
                    fields.forEach(f=>{ if(typeof data[f.name]==='string') f.value=data[f.name]; });
                    status.textContent='Restored. Apply to search.';
                };
                clear.onclick=()=>status.textContent=write('filters',null)?'Saved filters removed':'Storage unavailable';
            }
        }
        for(const table of pane.querySelectorAll('table.sheet-table,#cpRecent table')) {
            if(table.dataset.cpReady || !table.tHead) continue;
            table.dataset.cpReady='1';
            const heads=[...table.tHead.rows[0].cells];
            const n=heads.length;
            if(table.tFoot) {
                for(const cell of table.tFoot.querySelectorAll('[colspan]')) {
                    if(cell.textContent.trim()) continue;
                    const size=cell.colSpan;
                    cell.colSpan=1;
                    for(let i=1;i<size;i++) cell.after(cell.cloneNode());
                }
            }
            const rows=[...table.rows].filter(r=>r.cells.length>1);
            if(rows.some(r=>r.cells.length!==n)) continue;
            const cols=rows.map(r=>[...r.cells]);
            const fixed=i=>heads[i].className.includes('sticky') || !!heads[i].querySelector('input');
            const key='columns.'+heads.map(h=>h.dataset.prefLabel || h.textContent.trim()).join('|');
            let order=heads.map((_,i)=>i);
            const saved=read(key);
            function apply(){cols.forEach((cells,j)=>rows[j].append(...order.map(i=>cells[i])));}
            if(Array.isArray(saved)&&saved.length===n&&new Set(saved).size===n&&saved.every((x,i)=>Number.isInteger(x)&&x>=0&&x<n&&(!fixed(i)||x===i))){
                order=saved;apply();
            }
            let source;
            heads.forEach((head,i)=>{
                if(fixed(i)) return;
                head.draggable=true;
                head.title='Drag to move column. Double-click to reset.';
                head.ondragstart=e=>{source=i;e.dataTransfer.setData('text/plain',head.textContent);};
                head.ondragover=e=>e.preventDefault();
                head.ondragend=()=>source=undefined;
                head.ondrop=e=>{
                    e.preventDefault();
                    if(source===undefined) return;
                    const next=order.slice(), target=next.indexOf(i);
                    next.splice(next.indexOf(source),1);next.splice(target,0,source);
                    if(next.some((x,j)=>fixed(j)&&x!==j)) return;
                    order=next;apply();write(key,order);
                };
                head.ondblclick=()=>{order=heads.map((_,j)=>j);apply();write(key,null);};
            });
        }
    }
    enhance();
    new MutationObserver(changes=>{
        if(changes.some(c=>[...c.addedNodes].some(n=>n.nodeType===1&&(n.matches('form.filter-grid,table.sheet-table')||n.querySelector('form.filter-grid,table.sheet-table'))))) enhance();
    }).observe(pane,{childList:true,subtree:true});
})();
