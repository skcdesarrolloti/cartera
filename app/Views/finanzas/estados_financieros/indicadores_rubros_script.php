      const rubroNav=document.getElementById('indicadores-rubros-nav');
      if(rubroNav){
        const rubroButtons=Array.from(rubroNav.querySelectorAll('[data-indicator-rubro-button]'));
        const rubroPanels=Array.from(document.querySelectorAll('[data-indicator-rubro-panel]'));
        const indicatorSelect=document.getElementById('period-indicator-select');
        const lastIndicatorByRubro={rentabilidad:'ROE'};
        const filterForm=document.getElementById('ef-anio')?.form;
        let rubroInput=filterForm?.querySelector('input[name="indicadores_rubro"]');
        if(filterForm&&!rubroInput){rubroInput=document.createElement('input');rubroInput.type='hidden';rubroInput.name='indicadores_rubro';filterForm.appendChild(rubroInput);}
        const activateRubro=(key,focus=false)=>{
          rubroButtons.forEach(button=>{const active=button.dataset.indicatorRubroButton===key;button.classList.toggle('active',active);button.setAttribute('aria-selected',String(active));button.tabIndex=active?0:-1;if(active&&focus)button.focus();});
          rubroPanels.forEach(panel=>{panel.hidden=rubroNav.dataset.print!=='1'&&panel.dataset.indicatorRubroPanel!==key;});
          document.querySelectorAll('[data-indicator-rubro]').forEach(panel=>{panel.hidden=rubroNav.dataset.print!=='1'&&panel.dataset.indicatorRubro!==key;});
          const standardContent=document.getElementById('indicadores-standard-content');
          if(standardContent)standardContent.hidden=false;
          if(indicatorSelect){
            const options=Array.from(indicatorSelect.options);options.forEach(option=>{option.hidden=option.dataset.rubro!==key;});
            const selected=indicatorSelect.selectedOptions[0];
            if(!selected||selected.hidden){const remembered=options.find(option=>!option.hidden&&option.value===lastIndicatorByRubro[key]);const first=remembered||options.find(option=>!option.hidden);if(first){indicatorSelect.value=first.value;indicatorSelect.dispatchEvent(new Event('change',{bubbles:true}));}}
          }
          if(rubroInput)rubroInput.value=key;
          rubroNav.dataset.selectedRubro=key;
          document.dispatchEvent(new CustomEvent('indicator-rubro-change',{detail:key}));
          document.querySelectorAll('[aria-label="Selector vista indicadores"] a').forEach(link=>{const target=new URL(link.href,location.href);target.searchParams.set('indicadores_rubro',key);link.href=target.href;});
          requestAnimationFrame(()=>window.dispatchEvent(new Event('resize')));
        };
        indicatorSelect?.addEventListener('change',()=>{const option=indicatorSelect.selectedOptions[0];if(option)lastIndicatorByRubro[option.dataset.rubro]=option.value;});
        rubroButtons.forEach((button,index)=>{
          button.addEventListener('click',()=>activateRubro(button.dataset.indicatorRubroButton));
          button.addEventListener('keydown',event=>{let next=index;if(event.key==='ArrowRight')next=(index+1)%rubroButtons.length;else if(event.key==='ArrowLeft')next=(index+rubroButtons.length-1)%rubroButtons.length;else if(event.key==='Home')next=0;else if(event.key==='End')next=rubroButtons.length-1;else return;event.preventDefault();activateRubro(rubroButtons[next].dataset.indicatorRubroButton,true);});
        });
        activateRubro(rubroNav.dataset.selectedRubro);
        let printDetails=[];
        window.addEventListener('beforeprint',()=>{printDetails=Array.from(document.querySelectorAll('[data-indicator-details]')).filter(detail=>!detail.open);printDetails.forEach(detail=>{detail.open=true;});});
        window.addEventListener('afterprint',()=>{printDetails.forEach(detail=>{detail.open=false;});printDetails=[];});
      }
