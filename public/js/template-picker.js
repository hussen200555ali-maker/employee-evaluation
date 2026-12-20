/* CD-043-PHASE1-TEMPLATE-PICKER — Vanilla JS, no dependencies */
(function(){
  'use strict';

  var LABELS={employee:'فردي',employee_in_course:'دورة',employee_in_workshop:'ورشة',skill:'مهاري'};
  var ORDER=['employee','employee_in_course','employee_in_workshop','skill'];
  var state=null;

  function normalize(value){
    return String(value==null?'':value)
      .replace(/[\u064B-\u0652]/g,'')
      .replace(/\u0640/g,'')
      .replace(/[أإآ]/g,'ا')
      .replace(/ى/g,'ي')
      .replace(/ة/g,'ه')
      .toLowerCase()
      .trim();
  }

  function init(options){
    if(!options || !options.root || !options.hiddenInput) return;
    state={
      root:options.root,
      hidden:options.hiddenInput,
      positionSelect:options.positionSelect||null,
      data:Array.isArray(options.data)?options.data:[],
      requirePosition:options.requirePosition!==false,
      locked:options.locked===true,
      initialValue:String(options.hiddenInput.value||''),
      sort:'alpha',
      query:'',
      positionId:'',
      selectedId:String(options.hiddenInput.value||''),
      filtered:[]
    };
    state.trigger=state.root.querySelector('#template-picker-trigger');
    state.valueEl=state.root.querySelector('#template-picker-value');
    state.panel=state.root.querySelector('#template-picker-panel');
    state.search=state.root.querySelector('#template-picker-search');
    state.list=state.root.querySelector('#template-picker-list');
    state.empty=state.root.querySelector('#template-picker-empty');
    state.error=state.root.querySelector('#template-picker-error');
    state.sortButtons=Array.prototype.slice.call(state.root.querySelectorAll('.ts-sort-btn'));
    if(!state.trigger||!state.valueEl||!state.panel||!state.list) return;

    state.trigger.addEventListener('click',function(){ if(!state.trigger.disabled) toggle(); });
    if(state.search){
      state.search.addEventListener('input',function(){ state.query=this.value; render(); });
    }
    state.sortButtons.forEach(function(button){
      button.addEventListener('click',function(){
        state.sort=button.getAttribute('data-sort')||'alpha';
        state.sortButtons.forEach(function(b){ b.classList.toggle('is-active',b===button); });
        render();
      });
    });
    document.addEventListener('click',function(event){
      if(!state.root.contains(event.target)) close();
    });
    state.root.addEventListener('keydown',onKeydown);
    if(state.positionSelect){
      state.positionSelect.addEventListener('change',function(){ setPosition(this.value); });
    }
    setPosition(state.positionSelect?state.positionSelect.value:'');
    if(state.initialValue){
      var initial=state.data.filter(function(template){ return String(template.id)===state.initialValue; })[0];
      state.valueEl.textContent=initial?initial.template_name:String(state.initialValue);
    }
  }

  function isAllowed(template){
    if(!state.requirePosition) return true;
    var pid=template.target_position_id;
    return pid===null||pid===undefined||String(pid)===''||String(pid)===String(state.positionId);
  }

  function matches(template){
    var query=normalize(state.query);
    return !query||normalize(template.template_name).indexOf(query)!==-1;
  }

  function compareArabic(a,b){
    return String(a||'').localeCompare(String(b||''),'ar');
  }

  function sortTemplates(items){
    var list=items.slice();
    if(state.sort==='newest'){
      list.sort(function(a,b){
        return String(b.created_at||'').localeCompare(String(a.created_at||''))||compareArabic(a.template_name,b.template_name);
      });
    }else if(state.sort==='popular'){
      list.sort(function(a,b){
        return ((Number(b.usage_count)||0)-(Number(a.usage_count)||0))||compareArabic(a.template_name,b.template_name);
      });
    }else{
      list.sort(function(a,b){ return compareArabic(a.template_name,b.template_name); });
    }
    return list;
  }

  function render(){
    if(!state) return;
    var allowed=state.data.filter(isAllowed).filter(matches);
    state.filtered=sortTemplates(allowed);
    state.list.innerHTML='';
    var groups={};
    state.filtered.forEach(function(template){
      var key=template.target_type||'employee';
      if(!groups[key]) groups[key]=[];
      groups[key].push(template);
    });
    ORDER.forEach(function(type){
      var items=groups[type];
      if(!items||!items.length) return;
      var group=document.createElement('div');
      group.className='ts-group';
      group.setAttribute('role','group');
      group.setAttribute('aria-label',LABELS[type]||type);
      var heading=document.createElement('div');
      heading.className='ts-group-title';
      heading.textContent=LABELS[type]||type;
      group.appendChild(heading);
      items.forEach(function(template){
        var option=document.createElement('div');
        var isSelected=String(template.id)===String(state.selectedId);
        option.className='ts-option'+(isSelected?' is-active':'');
        option.setAttribute('role','option');
        option.setAttribute('aria-selected',isSelected?'true':'false');
        option.setAttribute('data-id',String(template.id));
        var name=document.createElement('span');
        name.textContent=template.template_name;
        var meta=document.createElement('span');
        meta.className='ts-option-meta';
        meta.textContent=(Number(template.usage_count)||0)+' استخدام';
        option.appendChild(name);
        option.appendChild(meta);
        option.addEventListener('click',function(){ select(template); });
        group.appendChild(option);
      });
      state.list.appendChild(group);
    });
    if(state.empty) state.empty.hidden=state.filtered.length>0;
  }

  function select(template){
    if(!state) return;
    state.selectedId=String(template.id);
    state.hidden.value=state.selectedId;
    state.valueEl.textContent=template.template_name;
    if(state.error) state.error.hidden=true;
    try{ state.hidden.dispatchEvent(new Event('change',{bubbles:true})); }catch(error){}
    close();
  }

  function open(){
    if(!state||state.trigger.disabled) return;
    state.panel.hidden=false;
    state.trigger.setAttribute('aria-expanded','true');
    if(state.search){
      state.search.value='';
      state.query='';
      render();
      state.search.focus();
    }else{
      render();
    }
  }

  function close(){
    if(!state) return;
    state.panel.hidden=true;
    state.trigger.setAttribute('aria-expanded','false');
  }

  function toggle(){
    if(state.panel.hidden) open(); else close();
  }

  function highlight(options,index){
    options.forEach(function(option,i){ option.classList.toggle('is-active',i===index); });
    var target=options[index];
    if(target&&target.scrollIntoView) target.scrollIntoView({block:'nearest'});
  }

  function onKeydown(event){
    if(!state||state.trigger.disabled) return;
    if(state.panel.hidden){
      if(event.key==='ArrowDown'||event.key==='ArrowUp'||event.key==='Enter'||event.key===' '){
        event.preventDefault();
        open();
      }
      return;
    }
    if(event.key==='Escape'){
      event.preventDefault();
      close();
      state.trigger.focus();
      return;
    }
    var options=Array.prototype.slice.call(state.list.querySelectorAll('.ts-option'));
    if(!options.length) return;
    var index=options.findIndex(function(option){ return option.classList.contains('is-active'); });
    if(event.key==='ArrowDown'){
      event.preventDefault();
      highlight(options,(index+1)%options.length);
    }else if(event.key==='ArrowUp'){
      event.preventDefault();
      highlight(options,(index-1+options.length)%options.length);
    }else if(event.key==='Enter'){
      event.preventDefault();
      if(index>=0) options[index].click();
    }
  }

  function setPosition(positionId){
    if(!state) return;
    state.positionId=String(positionId||'');
    var enabled=!state.requirePosition||!!state.positionId;
    state.trigger.disabled=state.locked||!enabled;
    state.root.setAttribute('data-ready',enabled?'1':'0');
    if(!enabled){
      state.hidden.value='';
      state.selectedId='';
      state.valueEl.textContent='اختر المنصب أولاً...';
      close();
      return;
    }
    var stillValid=state.selectedId&&state.data.some(function(template){
      return String(template.id)===String(state.selectedId)&&isAllowed(template);
    });
    if(!stillValid&&!(state.initialValue&&!state.requirePosition)){
      state.hidden.value='';
      state.selectedId='';
      state.valueEl.textContent=state.requirePosition?'-- اختر قالب التقييم --':'-- اختر قالب التقييم --';
    }
    if(state.search){ state.search.value=''; }
    state.query='';
    render();
  }

  function validate(){
    if(!state) return true;
    var valid=!!state.hidden.value;
    if(state.error) state.error.hidden=valid;
    return valid;
  }

  function getValue(){
    return state?state.hidden.value:'';
  }

  window.TemplatePicker={init:init,setPosition:setPosition,validate:validate,getValue:getValue};
})();