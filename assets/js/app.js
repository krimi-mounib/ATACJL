document.addEventListener('DOMContentLoaded',()=>{

  // If a dashboard shortcut points inside a collapsed disclosure, open it before scrolling.
  if(document.body.classList.contains('admin-area')&&window.location.hash){
    let hashId='';
    try{hashId=decodeURIComponent(window.location.hash.slice(1));}catch(_error){hashId=window.location.hash.slice(1);}
    const hashTarget=hashId?document.getElementById(hashId):null;
    const disclosure=hashTarget?hashTarget.closest('details'):null;
    if(disclosure&&!disclosure.open){
      disclosure.open=true;
      window.requestAnimationFrame(()=>hashTarget.scrollIntoView({block:'start'}));
    }
  }

  // Shared theme preference for public pages, member pages and admin pages.
  // The system preference is used on first visit; explicit choices persist across visits.
  const root=document.documentElement;
  const themeKey='atacjl-theme';
  const media=window.matchMedia('(prefers-color-scheme: dark)');
  const themeOrder=['system','light','dark'];
  const nextPreference=current=>themeOrder[(themeOrder.indexOf(current)+1)%themeOrder.length];
  const labelFor=preference=>preference==='system'?'System':preference==='dark'?'Dark':'Light';
  const applyTheme=preference=>{
    const resolved=preference==='system'?(media.matches?'dark':'light'):preference;
    root.dataset.theme=resolved;
    root.dataset.themePreference=preference;
    document.querySelectorAll('[data-theme-icon]').forEach(el=>{el.textContent=preference==='system'?'🖥️':(preference==='dark'?'🌙':'☀️');});
    document.querySelectorAll('[data-theme-label]').forEach(el=>{el.textContent=labelFor(preference);});
    document.querySelectorAll('[data-theme-toggle]').forEach(button=>{
      const next=labelFor(nextPreference(preference)).toLowerCase();
      const label=`Color theme: ${labelFor(preference)}. Activate to switch to ${next}.`;
      button.setAttribute('aria-label',label);
      button.setAttribute('title',label);
    });
    const themeColor=document.querySelector('meta[name="theme-color"]');
    if(themeColor)themeColor.setAttribute('content',resolved==='dark'?'#191A18':'#173B59');
  };
  let preference='system';
  try{preference=localStorage.getItem(themeKey)||'system';}catch(_error){/* Theme still works when browser storage is unavailable. */}
  if(!themeOrder.includes(preference))preference='system';
  applyTheme(preference);
  const onSystemThemeChange=()=>{if((root.dataset.themePreference||'system')==='system')applyTheme('system');};
  if(typeof media.addEventListener==='function')media.addEventListener('change',onSystemThemeChange);
  else if(typeof media.addListener==='function')media.addListener(onSystemThemeChange);
  document.querySelectorAll('[data-theme-toggle]').forEach(button=>button.addEventListener('click',()=>{
    preference=nextPreference(root.dataset.themePreference||'system');
    try{localStorage.setItem(themeKey,preference);}catch(_error){/* In-memory theme remains functional. */}
    applyTheme(preference);
  }));

  // Sticky welcome scene: a restrained scroll-linked blur + fade, updated once per frame.
  // Keep the blur modest (especially on phones) so the original visual effect stays smooth.
  const heroScenes=[...document.querySelectorAll('[data-scroll-hero]')];
  const reducedMotion=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if(heroScenes.length&&!reducedMotion){
    const heroConfigs=heroScenes.map(scene=>{
      const sticky=scene.querySelector('[data-hero-sticky]');
      const stickyTop=sticky?parseFloat(window.getComputedStyle(sticky).top)||0:0;
      return {scene,sticky,stickyTop,lastProgress:-1};
    }).filter(config=>config.sticky);
    let heroFramePending=false;
    const updateHeroScenes=()=>{
      heroConfigs.forEach(config=>{
        const {scene,sticky,stickyTop}=config;
        const sceneTop=scene.getBoundingClientRect().top;
        const range=Math.max(1,scene.offsetHeight-sticky.offsetHeight);
        const progress=Math.min(1,Math.max(0,(stickyTop-sceneTop)/range));
        // Avoid needless style writes when the browser reports a sub-pixel scroll change.
        if(Math.abs(progress-config.lastProgress)<0.001)return;
        config.lastProgress=progress;
        const step=Math.max(0,Math.min(10,Math.round(progress*10)));
        for(let i=0;i<=10;i++)scene.classList.remove('hero-progress-'+i);
        scene.classList.add('hero-progress-'+step);
      });
      heroFramePending=false;
    };
    const requestHeroUpdate=()=>{
      if(heroFramePending)return;
      heroFramePending=true;
      window.requestAnimationFrame(updateHeroScenes);
    };
    requestHeroUpdate();
    window.addEventListener('scroll',requestHeroUpdate,{passive:true});
    window.addEventListener('resize',()=>{
      heroConfigs.forEach(config=>{config.lastProgress=-1;});
      requestHeroUpdate();
    },{passive:true});
  }

  // Image fallback is independent of motion preference: the hero photograph
  // should still load for visitors who request reduced motion.
  heroScenes.forEach(scene=>{
    const photo=scene.querySelector('.hero-photo-image');
    if(photo)photo.addEventListener('error',()=>{
      const fallback=photo.dataset.fallbackSrc||'';
      if(fallback&&!photo.dataset.fallbackAttempted){
        photo.dataset.fallbackAttempted='true';
        photo.src=fallback;
        return;
      }
      scene.classList.add('hero-photo-unavailable');
    });
  });

  const navToggle=document.querySelector('[data-nav-toggle]');
  const nav=document.querySelector('[data-nav]');
  if(navToggle&&nav){
    navToggle.addEventListener('click',()=>{
      const open=nav.classList.toggle('open');
      navToggle.setAttribute('aria-expanded',String(open));
      navToggle.setAttribute('aria-label',open?'Close navigation':'Open navigation');
    });
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&nav.classList.contains('open')){nav.classList.remove('open');navToggle.setAttribute('aria-expanded','false');navToggle.focus();}});
  }
  const userToggle=document.querySelector('.user-menu-toggle');
  const userPanel=document.querySelector('.user-menu-panel');
  if(userToggle&&userPanel){
    userToggle.addEventListener('click',event=>{event.stopPropagation();const open=userPanel.classList.toggle('open');userToggle.setAttribute('aria-expanded',String(open));});
    document.addEventListener('click',event=>{if(!event.target.closest('.user-menu')){userPanel.classList.remove('open');userToggle.setAttribute('aria-expanded','false');}});
    document.addEventListener('keydown',event=>{if(event.key==='Escape'){userPanel.classList.remove('open');userToggle.setAttribute('aria-expanded','false');}});
  }
  const sidebarToggle=document.querySelector('[data-sidebar-toggle]');
  const sidebar=document.getElementById('appSidebar');
  if(sidebarToggle&&sidebar){
    const mobileSidebar=()=>window.matchMedia('(max-width: 1060px)').matches;
    const collapsedKey='atacjl-sidebar-collapsed';
    const sidebarIcon=sidebarToggle.querySelector('[data-sidebar-toggle-icon]');
    const setSidebarButton=(expanded,mobile)=>{
      const label=mobile?(expanded?'Close navigation':'Open navigation'):(expanded?'Collapse sidebar':'Expand sidebar');
      sidebarToggle.setAttribute('aria-expanded',String(expanded));
      sidebarToggle.setAttribute('aria-label',label);
      sidebarToggle.setAttribute('title',label);
      if(sidebarIcon)sidebarIcon.textContent=mobile?'☰':(expanded?'‹':'›');
    };
    const sidebarLinks=[...sidebar.querySelectorAll('.sidebar-link')];
    sidebarLinks.forEach(link=>{
      const label=[...link.childNodes]
        .filter(node=>!(node.nodeType===1&&node.classList.contains('nav-glyph')))
        .map(node=>node.textContent||'').join(' ').replace(/\s+/g,' ').trim();
      if(label){
        if(!link.hasAttribute('title'))link.setAttribute('title',label);
        if(!link.hasAttribute('aria-label'))link.setAttribute('aria-label',label);
      }
    });
    const initMobile=mobileSidebar();
    if(!initMobile){setSidebarButton(root.dataset.sidebarCollapsed!=='true',false);}
    else{setSidebarButton(false,true);}
    sidebarToggle.addEventListener('click',()=>{
      if(mobileSidebar()){
        const open=sidebar.classList.toggle('is-open');
        setSidebarButton(open,true);
        return;
      }
      sidebar.classList.remove('is-open');
      const collapsed=root.dataset.sidebarCollapsed!=='true';
      root.dataset.sidebarCollapsed=String(collapsed);
      try{localStorage.setItem(collapsedKey,String(collapsed));}catch(_error){/* The current-page toggle still works. */}
      setSidebarButton(!collapsed,false);
    });
    document.addEventListener('click',event=>{
      if(mobileSidebar()&&sidebar.classList.contains('is-open')&&!sidebar.contains(event.target)&&!sidebarToggle.contains(event.target)){
        sidebar.classList.remove('is-open');
        setSidebarButton(false,true);
      }
    });
    document.addEventListener('keydown',event=>{
      if(event.key==='Escape'&&sidebar.classList.contains('is-open')){
        sidebar.classList.remove('is-open');
        setSidebarButton(false,true);
        sidebarToggle.focus();
      }
    });
    window.addEventListener('resize',()=>{
      sidebar.classList.remove('is-open');
      setSidebarButton(mobileSidebar()?false:root.dataset.sidebarCollapsed!=='true',mobileSidebar());
    });
  }
  document.querySelectorAll('[data-confirm]').forEach(button=>button.addEventListener('click',event=>{if(!window.confirm(button.dataset.confirm||'Are you sure?'))event.preventDefault();}));

  // Bulk user selection is deliberately separate from row-level forms.
  const bulkUsersForm=document.querySelector('#bulk-users-form');
  if(bulkUsersForm){
    const rowChecks=[...document.querySelectorAll('.user-row-select')];
    const selectAll=document.querySelector('[data-select-all-users]');
    const countOutput=document.querySelector('[data-bulk-selection-count]');
    const refreshBulkCount=()=>{
      const selected=rowChecks.filter(input=>input.checked).length;
      if(countOutput)countOutput.textContent=`${selected} selected`;
      if(selectAll){
        const available=rowChecks.filter(input=>!input.disabled).length;
        selectAll.checked=available>0&&selected===available;
        selectAll.indeterminate=selected>0&&selected<available;
      }
    };
    rowChecks.forEach(input=>input.addEventListener('change',refreshBulkCount));
    if(selectAll)selectAll.addEventListener('change',()=>{
      rowChecks.forEach(input=>{if(!input.disabled)input.checked=selectAll.checked;});
      refreshBulkCount();
    });
    bulkUsersForm.addEventListener('submit',event=>{
      const selected=rowChecks.filter(input=>input.checked).length;
      if(selected===0){event.preventDefault();if(countOutput){countOutput.textContent='Select at least one account';countOutput.setAttribute('role','alert');}return;}
      const action=bulkUsersForm.querySelector('[name="bulk_action"]')?.value||'';
      if(!action){event.preventDefault();bulkUsersForm.querySelector('[name="bulk_action"]')?.focus();return;}
      // The server shows a separate confirmation page for deletion. No destructive action runs here.
    });
    refreshBulkCount();
  }

  // Filter page-copy fields without removing them from the form submission.
  const pageFieldSearch=document.querySelector('[data-page-field-search]');
  if(pageFieldSearch){
    const sections=[...document.querySelectorAll('[data-page-editor-section]')];
    sections.forEach(section=>{section.dataset.initialOpen=section.open?'true':'false';});
    const fields=[...document.querySelectorAll('[data-page-field]')];
    const counter=document.querySelector('[data-page-field-count]');
    const empty=document.querySelector('[data-page-field-empty]');
    const applyFieldFilter=()=>{
      const query=pageFieldSearch.value.trim().toLocaleLowerCase();
      let visible=0;
      sections.forEach(section=>{
        const sectionFields=[...section.querySelectorAll('[data-page-field]')];
        let sectionVisible=0;
        sectionFields.forEach(field=>{
          const text=(field.dataset.pageFieldText||field.textContent||'').toLocaleLowerCase();
          const match=query===''||text.includes(query);
          field.hidden=!match;
          if(match){sectionVisible++;visible++;}
        });
        section.hidden=sectionVisible===0;
        if(query!==''&&sectionVisible>0)section.open=true;
        else if(query==='' )section.open=section.dataset.initialOpen==='true';
      });
      if(counter)counter.textContent=`${visible} of ${fields.length} fields shown`;
      if(empty)empty.hidden=visible!==0;
    };
    pageFieldSearch.addEventListener('input',applyFieldFilter);
    applyFieldFilter();
  }

  document.querySelectorAll('.flash').forEach(flash=>{if(!flash.classList.contains('flash-static')){window.setTimeout(()=>flash.remove(),5500);}});

  // Animated, full-screen live search. The panel becomes a clean white search workspace.
  const searchOverlay=document.querySelector('[data-search-overlay]');
  if(searchOverlay){
    const openers=[...document.querySelectorAll('[data-search-open]')];
    const closers=[...searchOverlay.querySelectorAll('[data-search-close]')];
    const panel=searchOverlay.querySelector('.search-overlay-panel');
    const form=searchOverlay.querySelector('#globalSearchForm');
    const input=searchOverlay.querySelector('#globalSearchInput');
    const typeField=searchOverlay.querySelector('#globalSearchType');
    const filters=[...searchOverlay.querySelectorAll('[data-search-filter]')];
    const resultsBox=searchOverlay.querySelector('[data-search-results]');
    const status=searchOverlay.querySelector('[data-search-status]');
    const count=searchOverlay.querySelector('[data-search-count]');
    const seeAll=searchOverlay.querySelector('[data-search-see-all]');
    const endpoint=searchOverlay.dataset.searchEndpoint||'';
    const searchUrl=searchOverlay.dataset.searchUrl||'/search';
    const typeOrder=['project','news','event','gallery','member'];
    const typeLabels={project:'Projects',news:'News',event:'Events',gallery:'Gallery',member:'Members'};
    const typeIcons={project:'✳',news:'▤',event:'▦',gallery:'▧',member:'♙'};
    const reducedMotion=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let activeType='all';
    let debounceTimer=0;
    let activeRequest=null;
    let closeTimer=0;
    let lastOpener=null;

    const updateFilter=(value)=>{
      activeType=value;
      if(typeField)typeField.value=value;
      filters.forEach(button=>{
        const active=button.dataset.searchFilter===value;
        button.classList.toggle('is-active',active);
        button.setAttribute('aria-pressed',active?'true':'false');
      });
    };
    const updateSeeAll=(query)=>{
      if(!seeAll)return;
      seeAll.href=`${searchUrl}?${new URLSearchParams({q:query,type:activeType}).toString()}`;
      seeAll.hidden=query.length<2;
    };
    const setStatus=(message,isError=false)=>{
      if(!status)return;
      status.textContent=message;
      status.classList.toggle('is-error',isError);
    };
    const textNode=(tag,className,text)=>{
      const node=document.createElement(tag);
      if(className)node.className=className;
      node.textContent=text||'';
      return node;
    };
    const safeInternalUrl=(raw)=>{
      try{
        const url=new URL(raw,window.location.origin);
        return url.origin===window.location.origin?url.href:null;
      }catch(_error){return null;}
    };
    const buildResultCard=(item)=>{
      const href=safeInternalUrl(item.url);
      if(!href)return null;
      const article=document.createElement('article');
      article.className='search-result-card';
      const mediaLink=document.createElement('a');
      mediaLink.className='search-result-image';
      mediaLink.href=href;
      if(item.image){
        const image=document.createElement('img');
        image.src=item.image;
        image.alt='';
        image.loading='lazy';
        image.decoding='async';
        image.addEventListener('error',()=>mediaLink.replaceChildren(textNode('span','search-result-placeholder',typeIcons[item.type]||'⌕')),{once:true});
        mediaLink.append(image);
      }else{
        mediaLink.append(textNode('span','search-result-placeholder',typeIcons[item.type]||'⌕'));
      }
      const copy=document.createElement('div');
      copy.className='search-result-copy';
      copy.append(textNode('span',`search-result-type type-${item.type||'other'}`,item.type_label||typeLabels[item.type]||'Result'));
      const title=textNode('h3','',item.title||'Untitled');
      const titleLink=document.createElement('a');
      titleLink.href=href;
      titleLink.textContent=item.title||'Untitled';
      title.replaceChildren(titleLink);
      copy.append(title);
      if(item.meta)copy.append(textNode('small','search-result-meta',item.meta));
      if(item.excerpt)copy.append(textNode('p','',item.excerpt.replace(/\s+/g,' ').slice(0,180)));
      const action=document.createElement('a');
      action.className='text-link search-result-action';
      action.href=href;
      action.append(document.createTextNode(item.type==='member'?'View profile':'Explore'));
      action.append(textNode('span','',' →'));
      copy.append(action);
      article.append(mediaLink,copy);
      return article;
    };
    const renderResults=(items)=>{
      resultsBox.replaceChildren();
      const grouped=new Map();
      typeOrder.forEach(type=>grouped.set(type,[]));
      (Array.isArray(items)?items:[]).forEach(item=>{
        if(grouped.has(item.type))grouped.get(item.type).push(item);
      });
      let rendered=0;
      typeOrder.forEach(type=>{
        const rows=grouped.get(type)||[];
        if(!rows.length)return;
        const section=document.createElement('section');
        section.className='search-result-group';
        const heading=document.createElement('div');
        heading.className='search-result-group-heading';
        heading.append(textNode('h3','',typeLabels[type]||type));
        heading.append(textNode('span','search-group-count',String(rows.length)));
        const grid=document.createElement('div');
        grid.className='search-result-grid';
        let groupRendered=0;
        rows.forEach(item=>{
          const card=buildResultCard(item);
          if(card){grid.append(card);rendered++;groupRendered++;}
        });
        if(groupRendered){section.append(heading,grid);resultsBox.append(section);}
      });
      return rendered;
    };
    const runSearch=async()=>{
      const query=input.value.trim();
      updateSeeAll(query);
      if(query.length<2){
        if(activeRequest)activeRequest.abort();
        resultsBox.replaceChildren();
        count.textContent='';
        resultsBox.setAttribute('aria-busy','false');
        setStatus(query.length?'Keep typing to search.':'Type at least two characters to start searching.');
        return;
      }
      if(activeRequest)activeRequest.abort();
      activeRequest=new AbortController();
      resultsBox.setAttribute('aria-busy','true');
      setStatus('Searching projects, news, events and more…');
      try{
        const params=new URLSearchParams({q:query,type:activeType});
        const response=await fetch(`${endpoint}?${params.toString()}`,{
          method:'GET',
          headers:{'Accept':'application/json'},
          credentials:'same-origin',
          signal:activeRequest.signal
        });
        const data=await response.json();
        if(!response.ok||!data.success)throw new Error(data.error||`Search failed (${response.status}).`);
        if(input.value.trim()!==query)return;
        const rendered=renderResults(data.results||[]);
        count.textContent=rendered?`${rendered} result${rendered===1?'':'s'}`:'';
        if(rendered){
          setStatus('Results update as you type.');
        }else{
          const empty=document.createElement('section');
          empty.className='search-empty-state';
          empty.append(textNode('span','search-empty-state-mark','⌕'));
          empty.append(textNode('h3','','No matches yet'));
          empty.append(textNode('p','','Try a different keyword or choose another category.'));
          resultsBox.append(empty);
          setStatus('No results found. Try another keyword or category.');
        }
      }catch(error){
        if(error?.name==='AbortError')return;
        resultsBox.replaceChildren();
        count.textContent='';
        const empty=document.createElement('section');
        empty.className='search-empty-state is-error';
        empty.append(textNode('span','search-empty-state-mark','!'));
        empty.append(textNode('h3','','Search is temporarily unavailable'));
        empty.append(textNode('p','','Please try again, or use the full search page.'));
        resultsBox.append(empty);
        setStatus('Search could not be completed. You can still use the full search page.',true);
      }finally{
        resultsBox.setAttribute('aria-busy','false');
      }
    };
    const queueSearch=()=>{
      if(debounceTimer)window.clearTimeout(debounceTimer);
      debounceTimer=window.setTimeout(runSearch,240);
    };
    const openSearch=(button)=>{
      if(closeTimer)window.clearTimeout(closeTimer);
      lastOpener=button||document.activeElement;
      searchOverlay.hidden=false;
      searchOverlay.setAttribute('aria-hidden','false');
      document.body.classList.add('search-overlay-open');
      openers.forEach(opener=>opener.setAttribute('aria-expanded','true'));
      requestAnimationFrame(()=>{
        searchOverlay.classList.add('is-open');
        input.focus();
        if(input.value.trim().length>=2)runSearch();
      });
    };
    const closeSearch=()=>{
      if(searchOverlay.hidden)return;
      searchOverlay.classList.remove('is-open');
      searchOverlay.setAttribute('aria-hidden','true');
      document.body.classList.remove('search-overlay-open');
      openers.forEach(opener=>opener.setAttribute('aria-expanded','false'));
      if(activeRequest)activeRequest.abort();
      closeTimer=window.setTimeout(()=>{searchOverlay.hidden=true;},reducedMotion?0:240);
      if(lastOpener&&typeof lastOpener.focus==='function')lastOpener.focus();
    };

    openers.forEach(button=>button.addEventListener('click',()=>openSearch(button)));
    closers.forEach(button=>button.addEventListener('click',closeSearch));
    input.addEventListener('input',queueSearch);
    filters.forEach(button=>button.addEventListener('click',()=>{
      updateFilter(button.dataset.searchFilter||'all');
      queueSearch();
    }));
    form.addEventListener('submit',event=>{
      event.preventDefault();
      const query=input.value.trim();
      if(query.length<2){input.focus();setStatus('Enter at least two characters to search.');return;}
      window.location.assign(`${searchUrl}?${new URLSearchParams({q:query,type:activeType}).toString()}`);
    });
    document.addEventListener('keydown',event=>{
      if(searchOverlay.hidden)return;
      if(event.key==='Escape'){event.preventDefault();closeSearch();return;}
      if(event.key==='Tab'&&panel){
        const focusable=[...panel.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')].filter(el=>el.offsetParent!==null);
        if(!focusable.length)return;
        const first=focusable[0],last=focusable[focusable.length-1];
        if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}
        else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
      }
    });
  }

  // ATACJL public and admin content is now English-only.

  // Accessible full-screen gallery viewer with keyboard navigation and zoom.
  const photoViewer=document.querySelector('[data-photo-viewer]');
  if(photoViewer){
    const photoTriggers=[...document.querySelectorAll('[data-photo-open]')];
    const viewerImage=photoViewer.querySelector('[data-photo-viewer-image]');
    const viewerCaption=photoViewer.querySelector('[data-photo-viewer-caption]');
    const viewerCount=photoViewer.querySelector('[data-photo-viewer-count]');
    const zoomLabel=photoViewer.querySelector('[data-photo-zoom-level]');
    let currentPhoto=0;
    let zoom=1;
    let returnFocus=null;
    const updateZoom=()=>{
      if(viewerImage){viewerImage.classList.remove('zoom-100','zoom-125','zoom-150','zoom-175','zoom-200');viewerImage.classList.add('zoom-'+Math.round(zoom*100/25)*25);}
      if(zoomLabel)zoomLabel.textContent=`${Math.round(zoom*100)}%`;
    };
    const showPhoto=index=>{
      if(!photoTriggers.length||!viewerImage)return;
      currentPhoto=(index+photoTriggers.length)%photoTriggers.length;
      const trigger=photoTriggers[currentPhoto];
      viewerImage.src=trigger.dataset.photoSrc||'';
      viewerImage.alt=trigger.dataset.photoCaption||'ATACJL photograph';
      if(viewerCaption)viewerCaption.textContent=trigger.dataset.photoCaption||'ATACJL photograph';
      if(viewerCount)viewerCount.textContent=`${currentPhoto+1} / ${photoTriggers.length}`;
      zoom=1;updateZoom();
    };
    const openViewer=index=>{
      returnFocus=document.activeElement;
      showPhoto(index);
      if(typeof photoViewer.showModal==='function')photoViewer.showModal();
      else photoViewer.setAttribute('open','');
      document.body.classList.add('photo-viewer-open');
      photoViewer.querySelector('[data-photo-viewer-close]')?.focus();
    };
    const closeViewer=()=>{
      if(typeof photoViewer.close==='function'&&photoViewer.open)photoViewer.close();
      else photoViewer.removeAttribute('open');
      document.body.classList.remove('photo-viewer-open');
      if(returnFocus&&typeof returnFocus.focus==='function')returnFocus.focus();
    };
    photoTriggers.forEach((trigger,index)=>trigger.addEventListener('click',()=>openViewer(index)));
    photoViewer.querySelector('[data-photo-viewer-close]')?.addEventListener('click',closeViewer);
    photoViewer.querySelector('[data-photo-prev]')?.addEventListener('click',()=>showPhoto(currentPhoto-1));
    photoViewer.querySelector('[data-photo-next]')?.addEventListener('click',()=>showPhoto(currentPhoto+1));
    photoViewer.querySelector('[data-photo-zoom-in]')?.addEventListener('click',()=>{zoom=Math.min(4,zoom+.25);updateZoom();});
    photoViewer.querySelector('[data-photo-zoom-out]')?.addEventListener('click',()=>{zoom=Math.max(1,zoom-.25);updateZoom();});
    photoViewer.querySelector('[data-photo-zoom-reset]')?.addEventListener('click',()=>{zoom=1;updateZoom();});
    photoViewer.addEventListener('cancel',()=>document.body.classList.remove('photo-viewer-open'));
    photoViewer.addEventListener('click',event=>{if(event.target===photoViewer)closeViewer();});
    photoViewer.querySelector('.journal-photo-viewer-stage')?.addEventListener('wheel',event=>{
      if(!photoViewer.open)return;
      event.preventDefault();
      zoom=Math.max(1,Math.min(4,zoom+(event.deltaY<0?.15:-.15)));
      updateZoom();
    },{passive:false});
    viewerImage?.addEventListener('dblclick',()=>{zoom=zoom===1?2:1;updateZoom();});
    photoViewer.addEventListener('keydown',event=>{
      if(event.key==='ArrowLeft'){event.preventDefault();showPhoto(currentPhoto-1);}
      if(event.key==='ArrowRight'){event.preventDefault();showPhoto(currentPhoto+1);}
    });
  }

  // Gentle scroll reveals; disabled for users who request reduced motion.
  if(!window.matchMedia('(prefers-reduced-motion: reduce)').matches){
    document.body.classList.add('reveal-ready');
    const revealTargets=document.querySelectorAll('.section-head,.card,.feature,.about-highlight,.cta,.contact-form-panel,.contact-info-panel');
    revealTargets.forEach(el=>el.classList.add('reveal-on-scroll'));
    if('IntersectionObserver' in window){
      const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('is-visible');observer.unobserve(entry.target);}}),{threshold:.08});
      revealTargets.forEach(el=>observer.observe(el));
    }else revealTargets.forEach(el=>el.classList.add('is-visible'));
  }


  // Password fields: show/hide toggle and a live rules checklist.
  document.querySelectorAll('input[type="password"]').forEach((input)=>{
    if(input.closest('.pw-wrap'))return;
    const wrap=document.createElement('span');wrap.className='pw-wrap';
    input.parentNode.insertBefore(wrap,input);wrap.appendChild(input);
    const btn=document.createElement('button');btn.type='button';btn.className='pw-toggle';btn.textContent='Show';
    btn.setAttribute('aria-label','Show password');btn.setAttribute('aria-pressed','false');
    btn.addEventListener('click',()=>{
      const show=input.type==='password';input.type=show?'text':'password';
      btn.textContent=show?'Hide':'Show';btn.setAttribute('aria-pressed',show?'true':'false');btn.setAttribute('aria-label',show?'Hide password':'Show password');
    });
    wrap.appendChild(btn);
    if(input.hasAttribute('data-pw-rules')){
      const rules=document.createElement('p');rules.className='help pw-rules';rules.setAttribute('aria-live','polite');
      wrap.insertAdjacentElement('afterend',rules);
      const update=()=>{
        const v=input.value;
        const r=[[v.length>=8,'8+ characters'],[/[A-Za-z]/.test(v),'a letter'],[/\d/.test(v),'a number']];
        rules.textContent='';
        r.forEach(([ok,label],i)=>{const s=document.createElement('span');s.className=ok?'pw-ok':'pw-todo';s.textContent=(ok?'✓ ':'○ ')+label;rules.appendChild(s);if(i<r.length-1)rules.appendChild(document.createTextNode('  '));});
      };
      input.addEventListener('input',update);update();
    }
  });


  // Read-only fields that should be copied easily (e.g. recovery links).
  document.querySelectorAll('[data-select-all]').forEach((el)=>el.addEventListener('focus',()=>el.select()));

  // Share buttons: native share sheet where available, otherwise copy the link.
  document.querySelectorAll('.share-row').forEach((row)=>{
    const status=row.querySelector('.share-status');
    const say=(m)=>{if(status)status.textContent=m;};
    const native=row.querySelector('[data-share-native]');
    if(native&&navigator.share){
      native.hidden=false;
      native.addEventListener('click',()=>{navigator.share({title:native.dataset.shareTitle,url:native.dataset.shareUrl}).catch(()=>{});});
    }
    const copy=row.querySelector('[data-share-copy]');
    if(copy)copy.addEventListener('click',async()=>{
      const url=copy.dataset.shareUrl;const old=copy.textContent;
      try{await navigator.clipboard.writeText(url);}catch(_e){
        const t=document.createElement('textarea');t.value=url;t.className='clipboard-fallback';document.body.appendChild(t);t.select();try{document.execCommand('copy');}catch(_e2){}t.remove();
      }
      copy.textContent='Copied ✓';say('Link copied');setTimeout(()=>{copy.textContent=old;},1800);
    });
  });

  // Prevent accidental double submission while preserving browser validation.
  document.querySelectorAll('form[data-disable-on-submit]').forEach(form=>form.addEventListener('submit',()=>{const button=form.querySelector('[type="submit"]');if(button&&!button.disabled){button.dataset.originalText=button.textContent;button.disabled=true;button.textContent='Please wait…';}}));
});

/* V18.9 — friendly "Did you mean …?" hint on the registration email field (the server still does the real check). */
(function(){
  'use strict';
  var input=document.getElementById('register-email');
  if(!input)return;
  var popular=['gmail.com','googlemail.com','yahoo.com','yahoo.fr','hotmail.com','hotmail.fr','outlook.com','outlook.fr','live.com','live.fr','icloud.com','msn.com','protonmail.com','proton.me','topnet.tn','planet.tn','gnet.tn','tunet.tn','orange.tn'];
  function distance(a,b){
    var m=a.length,n=b.length,d=[],i,j;
    for(i=0;i<=m;i++){d[i]=[i];}
    for(j=1;j<=n;j++){d[0][j]=j;}
    for(i=1;i<=m;i++){for(j=1;j<=n;j++){
      d[i][j]=Math.min(d[i-1][j]+1,d[i][j-1]+1,d[i-1][j-1]+(a.charAt(i-1)===b.charAt(j-1)?0:1));
    }}
    return d[m][n];
  }
  var hint=document.createElement('p');
  hint.className='help email-hint';
  hint.setAttribute('role','status');
  hint.hidden=true;
  input.parentNode.appendChild(hint);
  input.addEventListener('blur',function(){
    var value=input.value.trim(),at=value.lastIndexOf('@');
    hint.hidden=true;
    if(at<1)return;
    var domain=value.slice(at+1).toLowerCase(),best='',bestDistance=3;
    if(popular.indexOf(domain)!==-1)return;
    popular.forEach(function(candidate){
      var distanceValue=distance(domain,candidate);
      if(distanceValue>=1&&distanceValue<bestDistance){best=candidate;bestDistance=distanceValue;}
    });
    if(!best)return;
    var suggestion=value.slice(0,at+1)+best;
    hint.textContent='Did you mean '+suggestion+'? ';
    var use=document.createElement('button');
    use.type='button';use.className='link-btn';use.textContent='Use this address';
    use.addEventListener('click',function(){input.value=suggestion;hint.hidden=true;input.focus();});
    hint.appendChild(use);
    hint.hidden=false;
  });
})();
