(() => {
  const holidays = {
    '2026-01-01': 'New Year’s Day','2026-02-17':'Chinese New Year','2026-02-25':'EDSA People Power Revolution Anniversary',
    '2026-03-20':'Eid’l Fitr','2026-04-02':'Maundy Thursday','2026-04-03':'Good Friday','2026-04-04':'Black Saturday',
    '2026-04-09':'Araw ng Kagitingan','2026-05-01':'Labor Day','2026-05-27':'Eid’l Adha','2026-06-12':'Independence Day',
    '2026-08-21':'Ninoy Aquino Day','2026-08-31':'National Heroes Day','2026-11-01':'All Saints’ Day','2026-11-02':'All Souls’ Day',
    '2026-11-30':'Bonifacio Day','2026-12-08':'Feast of the Immaculate Conception','2026-12-24':'Christmas Eve',
    '2026-12-25':'Christmas Day','2026-12-30':'Rizal Day','2026-12-31':'Last Day of the Year',
    '2027-01-01':'New Year’s Day','2027-02-06':'Chinese New Year','2027-02-25':'EDSA People Power Revolution Anniversary',
    '2027-03-25':'Maundy Thursday','2027-03-26':'Good Friday','2027-03-27':'Black Saturday','2027-04-09':'Araw ng Kagitingan',
    '2027-05-01':'Labor Day','2027-06-12':'Independence Day','2027-08-21':'Ninoy Aquino Day','2027-08-30':'National Heroes Day',
    '2027-11-01':'All Saints’ Day','2027-11-02':'All Souls’ Day','2027-11-30':'Bonifacio Day',
    '2027-12-08':'Feast of the Immaculate Conception','2027-12-24':'Christmas Eve','2027-12-25':'Christmas Day',
    '2027-12-30':'Rizal Day','2027-12-31':'Last Day of the Year'
  };
  const input = document.querySelector('#weddingDate');
  if (!input) return;
  const wrap = document.createElement('section');
  wrap.className = 'booking-date-picker';
  wrap.setAttribute('aria-label', 'Available wedding dates');
  wrap.innerHTML = '<div class="booking-date-head"><button type="button" data-month-step="-1" aria-label="Previous month">‹</button><strong data-month-label></strong><button type="button" data-month-step="1" aria-label="Next month">›</button></div><div class="booking-date-weekdays" aria-hidden="true"><span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span></div><div class="booking-date-days" role="group" aria-label="Calendar dates"></div><p class="booking-date-legend"><span class="legend-booked"></span> Booked <span class="legend-unavailable"></span> Unavailable <span class="legend-holiday"></span> Holiday</p><small class="date-availability-note" aria-live="polite">Loading date availability…</small><div class="booking-calendar-holidays"><h4>Philippine holidays this month</h4><ul data-holiday-list></ul><small>Holidays are shown for 2026 and 2027. Eid dates not yet proclaimed for 2027 will be added later. Holidays do not block booking dates.</small></div></section>';
  input.insertAdjacentElement('afterend', wrap);
  const grid = wrap.querySelector('.booking-date-days'), monthLabel = wrap.querySelector('[data-month-label]'), note = wrap.querySelector('.date-availability-note'), holidayList = wrap.querySelector('[data-holiday-list]');
  const localISO = (date) => `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
  const today = new Date(); today.setHours(0,0,0,0);
  let visible = input.value ? new Date(`${input.value}T12:00:00`) : new Date(today.getFullYear(), today.getMonth(), 1);
  visible.setDate(1);
  let reserved = new Set(), unavailable = new Set();
  const draw = () => {
    const year = visible.getFullYear(), month = visible.getMonth();
    monthLabel.textContent = visible.toLocaleDateString(undefined, {month:'long',year:'numeric'});
    grid.replaceChildren();
    for (let i=0;i<new Date(year,month,1).getDay();i++) { const spacer=document.createElement('span'); spacer.className='booking-date-empty'; grid.append(spacer); }
    const count=new Date(year,month+1,0).getDate();
    for(let day=1;day<=count;day++) {
      const date=new Date(year,month,day); date.setHours(0,0,0,0);
      const key=localISO(date), booked=reserved.has(key), adminUnavailable=unavailable.has(key), holiday=holidays[key], button=document.createElement('button');
      button.type='button'; button.className='booking-date-day'; if(holiday)button.classList.add('holiday');
      const number=document.createElement('span');number.className='booking-date-number';number.textContent=String(day);button.append(number);
      if(booked||holiday){const marker=document.createElement('small');marker.className='booking-date-marker';marker.textContent=adminUnavailable?'Unavailable':booked?'Booked':holiday;button.append(marker);}
      const ariaParts=[date.toLocaleDateString(undefined,{dateStyle:'full'})];if(booked)ariaParts.push(adminUnavailable?'Unavailable':'Already booked');if(holiday)ariaParts.push(`Holiday: ${holiday}`);button.setAttribute('aria-label',ariaParts.join(', '));
      if (key===input.value) {button.classList.add('selected');button.setAttribute('aria-pressed','true');}
      if (date.getTime()===today.getTime()) button.classList.add('today');
      if (booked) {button.disabled=true;button.classList.add(adminUnavailable?'unavailable':'booked');}
      else if(date<today){button.disabled=true;button.classList.add('past');}
      button.title=[adminUnavailable?'Unavailable':booked?'Already booked':'',holiday||''].filter(Boolean).join(' · ');
      button.addEventListener('click',()=>{input.value=key;input.setCustomValidity('');input.dispatchEvent(new Event('change',{bubbles:true}));draw();});
      grid.append(button);
    }
    holidayList.replaceChildren();
    const currentHolidays=Object.entries(holidays).filter(([key])=>{const d=new Date(`${key}T12:00:00`);return d.getFullYear()===year&&d.getMonth()===month;});
    if(!currentHolidays.length){const li=document.createElement('li');li.textContent='No listed national holidays this month.';holidayList.append(li);}
    currentHolidays.forEach(([key,label])=>{const li=document.createElement('li'),date=document.createElement('time'),name=document.createElement('strong');date.dateTime=key;date.textContent=new Date(`${key}T12:00:00`).toLocaleDateString(undefined,{month:'short',day:'numeric'});name.textContent=label;li.append(date,name);holidayList.append(li);});
  };
  wrap.querySelectorAll('[data-month-step]').forEach(button=>button.addEventListener('click',()=>{visible.setMonth(visible.getMonth()+Number(button.dataset.monthStep));draw();}));
  input.addEventListener('change',()=>{
    if(input.value && reserved.has(input.value)){input.setCustomValidity('This wedding date is unavailable. Please choose another date.');note.textContent='That date is unavailable. Please choose an available day.';}
    else {input.setCustomValidity('');if(input.value){const chosen=new Date(`${input.value}T12:00:00`);visible=new Date(chosen.getFullYear(),chosen.getMonth(),1);note.textContent='Date is available.';}draw();}
  });
  const load=()=>fetch('../../api/booking_dates.php',{cache:'no-store'}).then(response=>{if(!response.ok)throw new Error('Availability unavailable');return response.json();}).then(data=>{
    reserved=new Set(data.dates||[]);unavailable=new Set(data.unavailableDates||[]);
    if(input.value&&reserved.has(input.value)){input.setCustomValidity('This wedding date is unavailable. Please choose another date.');note.textContent='That date is unavailable. Choose an available day.';}
    else {input.setCustomValidity('');note.textContent='Choose an available date. Pink dates are booked, amber dates are unavailable, and gold dates are holidays.';}
    draw();
  }).catch(()=>{note.textContent='Could not load availability. The server will verify your date when you submit.';draw();});
  draw(); load();
  window.setInterval(load, 10000);
  window.addEventListener('focus', load);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) load(); });
})();
