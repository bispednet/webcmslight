(() => {
    'use strict';
    const box=document.querySelector('[data-compare]');
    if (!box) return;
    const en=document.documentElement.lang==='en';
    const money=new Intl.NumberFormat(en?'en-IE':'it-IT',{style:'currency',currency:'EUR'});
    const period=box.querySelector('[data-months]');
    const rows=[...box.querySelectorAll('fieldset')];
    const message=box.querySelector('[data-result]');
    const empty=message.textContent;
    function cents(input,optional) {
        const value=input.value.trim();
        const match=/^([0-9]{1,6})(?:[,.]([0-9]{1,2}))?$/.exec(value);
        input.setAttribute('aria-invalid',String(!!value&&!match));
        if(!value) return optional?0:null;
        return match?Number(match[1])*100+Number((match[2]||'').padEnd(2,'0')):null;
    }
    function update() {
        const totals=rows.map(row=>{
            const fee=cents(row.querySelector('[data-payment]'),false);
            const extra=cents(row.querySelector('[data-extras]'),true);
            const total=fee!==null && extra!==null?fee*Number(period.value)+extra:null;
            row.querySelector('[data-total]').textContent=total===null?'—':money.format(total/100);
            return total;
        });
        if(box.querySelector('[aria-invalid=true]')){
            message.textContent=en?'Enter a valid amount, for example 9.99.':'Controlla gli importi. Esempio valido 9,99 €.';
        }else if(totals.includes(null))message.textContent=empty;
        else{
            const diff=totals[1]-totals[0];
            const amount=money.format(Math.abs(diff)/100);
            message.textContent=diff===0?(en?'The totals are equal.':'Il costo totale è uguale.')
                :(en?'Over '+period.value+' months, the new plan costs '+amount+(diff>0?' more.':' less.')
                    :'In '+period.value+' mesi la nuova tariffa costa '+amount+(diff>0?' in più.':' in meno.'));
        }
    }
    box.addEventListener('input',update);
    period.addEventListener('change',update);
    update();
    box.hidden=false;
    for(const action of document.querySelectorAll('[data-use-plan]')){
        action.hidden=false;
        action.addEventListener('click',()=>{
            const {term,fee,cost}=action.dataset;
            const euros=cents=>(Number(cents)/100).toFixed(2).replace('.',en?'.':',');
            if(!Array.from(period.options).some(option=>option.value===term)){
                period.add(new Option(term+(en?' months':' mesi'),term));
            }
            period.value=term;
            rows[1].querySelector('[data-payment]').value=euros(fee);
            rows[1].querySelector('[data-extras]').value=euros(cost);
            const details=box.closest('details');
            details.open=true;
            update();
            rows[0].querySelector('[data-payment]').focus({preventScroll:true});
            details.scrollIntoView({block:'start'});
        });
    }
})();
