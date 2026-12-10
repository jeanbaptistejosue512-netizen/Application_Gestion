(()=>{
 const toggle=document.getElementById('menuToggle'),sidebar=document.getElementById('sidebar');
 if(toggle&&sidebar)toggle.addEventListener('click',()=>sidebar.classList.toggle('open'));
 document.querySelectorAll('[data-table-search]').forEach(input=>input.addEventListener('input',()=>{const table=input.closest('.table-panel')?.querySelector('tbody');if(!table)return;const term=input.value.toLocaleLowerCase();table.querySelectorAll('tr').forEach(row=>row.hidden=!row.textContent.toLocaleLowerCase().includes(term));}));
 const lines=document.getElementById('saleLines'),add=document.getElementById('addSaleLine'),total=document.getElementById('saleTotal');
 const update=()=>{if(!lines||!total)return;let sum=0;lines.querySelectorAll('.sale-line').forEach(row=>{const opt=row.querySelector('select')?.selectedOptions[0],qty=Number(row.querySelector('input')?.value||0);sum+=Number(opt?.dataset.price||0)*qty;});total.textContent=sum.toLocaleString('fr-FR',{minimumFractionDigits:2,maximumFractionDigits:2});};
 if(lines){lines.addEventListener('change',update);lines.addEventListener('input',update);lines.addEventListener('click',e=>{if(e.target.classList.contains('remove-line')){e.target.closest('.sale-line').remove();update();}});update();}
 if(add&&lines){add.addEventListener('click',()=>{const first=lines.querySelector('.sale-line');if(!first)return;const row=first.cloneNode(true);row.querySelector('input').value='1';lines.appendChild(row);update();});}
})();
