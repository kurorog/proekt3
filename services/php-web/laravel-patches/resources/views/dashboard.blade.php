@extends('layouts.app')

@section('content')
<div class="container pb-5">
  {{-- Астрономические события (AstronomyAPI) - перенесено перед скоростью и высотой МКС --}}
  <div class="row g-3 mb-4">
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="card-title m-0">Астрономические события (AstronomyAPI)</h5>
            <form id="astroForm" class="row g-2 align-items-center">
              <div class="col-auto">
                <select class="form-control form-control-sm" name="body" title="Тело">
                  <option value="sun">Солнце</option>
                  <option value="moon">Луна</option>
                </select>
              </div>
              <div class="col-auto">
                <input type="number" step="0.000001" min="-90" max="90" class="form-control form-control-sm" name="lat" placeholder="широта" title="Широта: -90 до 90" required>
              </div>
              <div class="col-auto">
                <input type="number" step="0.000001" min="-180" max="180" class="form-control form-control-sm" name="lon" placeholder="долгота" title="Долгота: -180 до 180" required>
              </div>
              <div class="col-auto">
                <input type="date" class="form-control form-control-sm" name="from_date" id="astroFromDate" value="" placeholder="От" title="Начальная дата" required>
              </div>
              <div class="col-auto">
                <input type="date" class="form-control form-control-sm" name="to_date" id="astroToDate" value="" placeholder="До" title="Конечная дата" required>
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-primary" type="submit">Показать</button>
              </div>
            </form>
          </div>

          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr><th>#</th><th>Тело</th><th>Событие</th><th>Когда (UTC)</th><th>Дополнительно</th></tr>
              </thead>
              <tbody id="astroBody">
                <tr><td colspan="5" class="text-muted">нет данных</td></tr>
              </tbody>
            </table>
          </div>

          <details class="mt-2">
            <summary>► Полный JSON</summary>
            <pre id="astroRaw" class="bg-light rounded p-2 small m-0" style="white-space:pre-wrap"></pre>
          </details>
        </div>
      </div>
    </div>
  </div>

  {{-- верхние карточки с анимацией --}}
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-0 h-100 animate-card">
        <div class="card-body text-center">
          <div class="small text-muted mb-2"><i class="bi bi-speedometer2"></i> Скорость МКС</div>
          <div class="fs-3 fw-bold text-primary">
            {{ isset(($iss['payload'] ?? [])['velocity']) ? number_format($iss['payload']['velocity'],0,'',' ') : '—' }}
            <small class="fs-6 text-muted">км/ч</small>
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-0 h-100 animate-card">
        <div class="card-body text-center">
          <div class="small text-muted mb-2"><i class="bi bi-arrow-up-circle"></i> Высота МКС</div>
          <div class="fs-3 fw-bold text-success">
            {{ isset(($iss['payload'] ?? [])['altitude']) ? number_format($iss['payload']['altitude'],0,'',' ') : '—' }}
            <small class="fs-6 text-muted">км</small>
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-0 h-100 animate-card">
        <div class="card-body text-center">
          <div class="small text-muted mb-2"><i class="bi bi-geo-alt"></i> Широта</div>
          <div class="fs-5 fw-bold">
            {{ isset(($iss['payload'] ?? [])['latitude']) ? number_format($iss['payload']['latitude'],4) : '—' }}°
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-0 h-100 animate-card">
        <div class="card-body text-center">
          <div class="small text-muted mb-2"><i class="bi bi-globe"></i> Долгота</div>
          <div class="fs-5 fw-bold">
            {{ isset(($iss['payload'] ?? [])['longitude']) ? number_format($iss['payload']['longitude'],4) : '—' }}°
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    {{-- левая колонка: JWST наблюдение (как раньше было под APOD можно держать своим блоком) --}}
    <div class="col-lg-7">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title">JWST — выбранное наблюдение</h5>
          <div class="text-muted">Этот блок остаётся как был (JSON/сводка). Основная галерея ниже.</div>
        </div>
      </div>
    </div>

    {{-- правая колонка: карта МКС --}}
    <div class="col-lg-5">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title">МКС — положение и движение</h5>
          <div id="map" class="rounded mb-2 border" style="height:300px"></div>
          <div class="row g-2">
            <div class="col-6"><canvas id="issSpeedChart" height="110"></canvas></div>
            <div class="col-6"><canvas id="issAltChart"   height="110"></canvas></div>
          </div>
        </div>
      </div>
    </div>

    {{-- НИЖНЯЯ ПОЛОСА: НОВАЯ ГАЛЕРЕЯ JWST --}}
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="card-title m-0">JWST — последние изображения</h5>
            <form id="jwstFilter" class="row g-2 align-items-center">
              <div class="col-auto">
                <select class="form-select form-select-sm" name="source" id="srcSel">
                  <option value="jpg" selected>Все JPG</option>
                  <option value="suffix">По суффиксу</option>
                  <option value="program">По программе</option>
                </select>
              </div>
              <div class="col-auto">
                <input type="text" class="form-control form-control-sm" name="suffix" id="suffixInp" placeholder="_cal / _thumb" style="width:140px;display:none">
                <input type="text" class="form-control form-control-sm" name="program" id="progInp" placeholder="2734" style="width:110px;display:none">
              </div>
              <div class="col-auto">
                <select class="form-select form-select-sm" name="instrument" style="width:130px">
                  <option value="">Любой инструмент</option>
                  <option>NIRCam</option><option>MIRI</option><option>NIRISS</option><option>NIRSpec</option><option>FGS</option>
                </select>
              </div>
              <div class="col-auto">
                <select class="form-select form-select-sm" name="perPage" style="width:90px">
                  <option>12</option><option selected>24</option><option>36</option><option>48</option>
                </select>
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-primary" type="submit">Показать</button>
              </div>
            </form>
          </div>

          <style>
            .jwst-slider{position:relative}
            .jwst-track{
              display:flex; gap:.75rem; overflow:auto; scroll-snap-type:x mandatory; padding:.25rem;
            }
            .jwst-item{flex:0 0 180px; scroll-snap-align:start}
            .jwst-item img{width:100%; height:180px; object-fit:cover; border-radius:.5rem}
            .jwst-cap{font-size:.85rem; margin-top:.25rem}
            .jwst-nav{position:absolute; top:40%; transform:translateY(-50%); z-index:2}
            .jwst-prev{left:-.25rem} .jwst-next{right:-.25rem}
          </style>

          <div class="jwst-slider">
            <button class="btn btn-light border jwst-nav jwst-prev" type="button" aria-label="Предыдущий">‹</button>
            <div id="jwstTrack" class="jwst-track border rounded"></div>
            <button class="btn btn-light border jwst-nav jwst-next" type="button" aria-label="Следующий">›</button>
          </div>

          <div id="jwstInfo" class="small text-muted mt-2"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
@keyframes slideIn {
  from { opacity: 0; transform: translateX(-20px); }
  to { opacity: 1; transform: translateX(0); }
}
.animate-card {
  animation: slideIn 0.5s ease-out;
  animation-fill-mode: both;
}
.animate-card:nth-child(1) { animation-delay: 0.1s; }
.animate-card:nth-child(2) { animation-delay: 0.2s; }
.animate-card:nth-child(3) { animation-delay: 0.3s; }
.animate-card:nth-child(4) { animation-delay: 0.4s; }
</style>

<script>
document.addEventListener('DOMContentLoaded', async function () {
  // ====== карта и графики МКС ======
  if (typeof L !== 'undefined' && typeof Chart !== 'undefined') {
    const last = @json(($iss['payload'] ?? []));
    let lat0 = Number(last.latitude || 0), lon0 = Number(last.longitude || 0);
    const map = L.map('map', { attributionControl:false }).setView([lat0||0, lon0||0], lat0?3:2);
    L.tileLayer('https://{s}.tile.openstreetmap.de/{z}/{x}/{y}.png', { noWrap:true }).addTo(map);
    const trail  = L.polyline([], {weight:3, color: '#0d6efd'}).addTo(map);
    const marker = L.marker([lat0||0, lon0||0], {icon: L.divIcon({className: 'iss-marker', html: '<i class="bi bi-rocket-takeoff" style="font-size:24px;color:#0d6efd;"></i>'})}).addTo(map).bindPopup('МКС');

    const speedChart = new Chart(document.getElementById('issSpeedChart'), {
      type: 'line', 
      data: { labels: [], datasets: [{ label: 'Скорость км/ч', data: [], borderColor: 'rgb(13, 110, 253)', tension: 0.4 }] },
      options: { responsive: true, maintainAspectRatio: false, scales: { x: { display: false }, y: { beginAtZero: false } } }
    });
    const altChart = new Chart(document.getElementById('issAltChart'), {
      type: 'line', 
      data: { labels: [], datasets: [{ label: 'Высота км', data: [], borderColor: 'rgb(25, 135, 84)', tension: 0.4 }] },
      options: { responsive: true, maintainAspectRatio: false, scales: { x: { display: false }, y: { beginAtZero: false } } }
    });

    async function loadTrend() {
      try {
        const r = await fetch('/api/iss/trend');
        const response = await r.json();
        const js = response.data || response;
        
        // Try to get points from new endpoint
        const pointsR = await fetch('/api/iss/points?limit=240');
        const pointsResponse = await pointsR.json();
        const pointsData = pointsResponse.data || pointsResponse;
        
        const pts = Array.isArray(pointsData.points) ? pointsData.points.map(p => [p.latitude, p.longitude]).filter(p => p[0] && p[1]) : [];
        if (pts.length) {
          trail.setLatLngs(pts);
          marker.setLatLng(pts[pts.length-1]);
          map.setView(pts[pts.length-1], 3);
        }
        
        if (Array.isArray(pointsData.points) && pointsData.points.length > 0) {
          const t = pointsData.points.map(p => new Date(p.at).toLocaleTimeString());
          speedChart.data.labels = t;
          speedChart.data.datasets[0].data = pointsData.points.map(p => p.velocity || 0);
          speedChart.update('active');
          altChart.data.labels = t;
          altChart.data.datasets[0].data = pointsData.points.map(p => p.altitude || 0);
          altChart.update('active');
        }
      } catch(e) {
        console.error('Error loading trend:', e);
      }
    }
    loadTrend();
    setInterval(loadTrend, 15000);
  }

  // ====== JWST ГАЛЕРЕЯ ======
  const track = document.getElementById('jwstTrack');
  const info  = document.getElementById('jwstInfo');
  const form  = document.getElementById('jwstFilter');
  const srcSel = document.getElementById('srcSel');
  const sfxInp = document.getElementById('suffixInp');
  const progInp= document.getElementById('progInp');

  function toggleInputs(){
    sfxInp.style.display  = (srcSel.value==='suffix')  ? '' : 'none';
    progInp.style.display = (srcSel.value==='program') ? '' : 'none';
  }
  srcSel.addEventListener('change', toggleInputs); toggleInputs();

  async function loadFeed(qs){
    track.innerHTML = '<div class="p-3 text-muted">Загрузка…</div>';
    info.textContent= '';
    try{
      const url = '/api/jwst/feed?'+new URLSearchParams(qs).toString();
      const r = await fetch(url);
      const js = await r.json();
      track.innerHTML = '';
      (js.items||[]).forEach(it=>{
        const fig = document.createElement('figure');
        fig.className = 'jwst-item m-0';
        fig.innerHTML = `
          <a href="${it.link||it.url}" target="_blank" rel="noreferrer">
            <img loading="lazy" src="${it.url}" alt="JWST">
          </a>
          <figcaption class="jwst-cap">${(it.caption||'').replaceAll('<','&lt;')}</figcaption>`;
        track.appendChild(fig);
      });
      info.textContent = `Источник: ${js.source} · Показано ${js.count||0}`;
    }catch(e){
      track.innerHTML = '<div class="p-3 text-danger">Ошибка загрузки</div>';
    }
  }

  form.addEventListener('submit', function(ev){
    ev.preventDefault();
    const fd = new FormData(form);
    const q = Object.fromEntries(fd.entries());
    loadFeed(q);
  });

  // навигация
  document.querySelector('.jwst-prev').addEventListener('click', ()=> track.scrollBy({left:-600, behavior:'smooth'}));
  document.querySelector('.jwst-next').addEventListener('click', ()=> track.scrollBy({left: 600, behavior:'smooth'}));

  // стартовые данные
  loadFeed({source:'jpg', perPage:24});

  // ====== АСТРОНОМИЧЕСКИЕ СОБЫТИЯ (AstronomyAPI) ======
  const astroForm = document.getElementById('astroForm');
  const astroBody = document.getElementById('astroBody');
  const astroRaw  = document.getElementById('astroRaw');

  if (astroForm && astroBody && astroRaw) {
    function parseAstronomyData(data) {
      const rows = [];
      if (!data || !data.data) {
        return rows;
      }
      
      // According to official documentation:
      // https://docs.astronomyapi.com/endpoints/bodies/events
      // https://docs.astronomyapi.com/requests-and-response/event-properties
      // Structure: data.rows[].events[]
      const dataRows = data.data.rows || [];
      
      dataRows.forEach((row) => {
        const bodyName = row.body?.name || row.body?.id || '—';
        const events = row.events || [];
        
        if (events.length > 0) {
          events.forEach((event) => {
            const eventType = event.type || 'Событие';
            
            // Parse eventHighlights according to documentation
            // Available highlights: penumbralStart, partialStart, fullStart, totalStart, 
            // peak, totalEnd, fullEnd, partialEnd, penumbralEnd
            if (event.eventHighlights) {
              const highlights = event.eventHighlights;
              
              // Create rows for each highlight that has a date
              const highlightOrder = [
                { key: 'penumbralStart', label: 'Начало полутени' },
                { key: 'partialStart', label: 'Начало частичного' },
                { key: 'fullStart', label: 'Начало полного' },
                { key: 'totalStart', label: 'Начало полного затмения' },
                { key: 'peak', label: 'Пик' },
                { key: 'totalEnd', label: 'Конец полного затмения' },
                { key: 'fullEnd', label: 'Конец полного' },
                { key: 'partialEnd', label: 'Конец частичного' },
                { key: 'penumbralEnd', label: 'Конец полутени' }
              ];
              
              let hasHighlights = false;
              highlightOrder.forEach(({ key, label }) => {
                const highlight = highlights[key];
                if (highlight && highlight.date) {
                  hasHighlights = true;
                  const alt = highlight.altitude !== undefined ? `${highlight.altitude}°` : '';
                  const extraParts = [alt];
                  
                  // Add obscuration info if available
                  if (event.extraInfo?.obscuration !== undefined) {
                    extraParts.push(`Затмение: ${(event.extraInfo.obscuration * 100).toFixed(1)}%`);
                  }
                  
                  rows.push({
                    name: bodyName,
                    type: eventType,
                    when: highlight.date,
                    extra: extraParts.filter(x => x).join(' | ') || label
                  });
                }
              });
              
              // If no highlights found, use rise/set as fallback
              if (!hasHighlights) {
                if (event.rise) {
                  rows.push({
                    name: bodyName,
                    type: eventType,
                    when: event.rise,
                    extra: 'Восход'
                  });
                }
                if (event.set) {
                  rows.push({
                    name: bodyName,
                    type: eventType,
                    when: event.set,
                    extra: 'Закат'
                  });
                }
              }
            } else {
              // No eventHighlights - use rise/set times
              if (event.rise) {
                rows.push({
                  name: bodyName,
                  type: eventType,
                  when: event.rise,
                  extra: 'Восход'
                });
              }
              if (event.set) {
                rows.push({
                  name: bodyName,
                  type: eventType,
                  when: event.set,
                  extra: 'Закат'
                });
              }
              
              // If no rise/set, create basic event entry
              if (!event.rise && !event.set) {
                const extraParts = [];
                if (event.extraInfo?.obscuration !== undefined) {
                  extraParts.push(`Затмение: ${(event.extraInfo.obscuration * 100).toFixed(1)}%`);
                }
                rows.push({
                  name: bodyName,
                  type: eventType,
                  when: '—',
                  extra: extraParts.join(', ') || 'Нет данных о времени'
                });
              }
            }
          });
        }
      });
      
      // Fallback: try table structure if rows structure not found (old format)
      if (rows.length === 0 && data.data.table) {
        const table = data.data.table;
        const headers = table.header || [];
        const tableRows = table.rows || [];
        
        tableRows.forEach((row) => {
          const bodyName = row.entry?.name || row.entry?.id || '—';
          
          if (row.cells && row.cells.length > 0) {
            row.cells.forEach((cell, idx) => {
              const header = headers[idx] || '';
              let value = cell;
              
              if (typeof cell === 'object' && cell !== null) {
                value = cell.value || cell.text || cell.date || cell.time || cell.name || JSON.stringify(cell);
              }
              
              if (value && value !== '' && value !== 'null' && value !== 'undefined') {
                rows.push({
                  name: bodyName,
                  type: cell?.type || cell?.event_type || header || 'Событие',
                  when: cell?.time || cell?.date || cell?.when || value || '—',
                  extra: cell?.magnitude || cell?.altitude || cell?.extra || ''
                });
              }
            });
          }
        });
      }
      
      return rows;
    }

    async function loadAstro(q){
      astroBody.innerHTML = '<tr><td colspan="5" class="text-muted">Загрузка…</td></tr>';
      
      // Build query params
      const params = new URLSearchParams();
      if (q.body) params.set('body', q.body);
      if (q.lat) params.set('lat', q.lat);
      if (q.lon) params.set('lon', q.lon);
      if (q.from_date) params.set('from_date', q.from_date);
      if (q.to_date) params.set('to_date', q.to_date);
      
      // Use server-side proxy to avoid CORS issues
      const url = '/api/astro/events?' + params.toString();
      try{
        const r  = await fetch(url);
        const js = await r.json();
        astroRaw.textContent = JSON.stringify(js, null, 2);

        // Check for errors first
        if (js.error || js.code >= 400) {
          astroBody.innerHTML = '<tr><td colspan="5" class="text-danger">Ошибка: ' + (js.error || 'Неизвестная ошибка') + '</td></tr>';
          return;
        }

        // Parse AstronomyAPI table structure
        const rows = parseAstronomyData(js);
        
        if (!rows.length) {
          const table = js.data?.table;
          const hasRows = table?.rows && table.rows.length > 0;
          const hasCells = hasRows && table.rows.some(r => r.cells && r.cells.length > 0);
          
          let message = 'события не найдены';
          if (hasRows && !hasCells) {
            message = 'В выбранном диапазоне дат нет событий. Попробуйте изменить даты или выбрать другое тело (Солнце/Луна).';
          } else if (!hasRows) {
            message = 'Нет данных для отображения. Проверьте параметры запроса.';
          }
          
          astroBody.innerHTML = `<tr><td colspan="5" class="text-muted">${message}</td></tr>`;
          return;
        }
        
        astroBody.innerHTML = rows.slice(0,200).map((r,i)=>`
          <tr>
            <td>${i+1}</td>
            <td>${r.name || '—'}</td>
            <td>${r.type || '—'}</td>
            <td><code>${r.when || '—'}</code></td>
            <td>${r.extra || ''}</td>
          </tr>
        `).join('');
      }catch(e){
        astroBody.innerHTML = '<tr><td colspan="5" class="text-danger">ошибка загрузки: ' + e.message + '</td></tr>';
        astroRaw.textContent = 'Ошибка: ' + e.message;
      }
    }

    // Set max date for to_date field (today)
    const toDateInput = document.getElementById('astroToDate');
    const fromDateInput = document.getElementById('astroFromDate');
    const today = new Date().toISOString().split('T')[0];
    if (toDateInput) {
      toDateInput.setAttribute('max', today);
    }
    
    // Update to_date min when from_date changes
    if (fromDateInput && toDateInput) {
      fromDateInput.addEventListener('change', function() {
        const fromDate = this.value;
        if (fromDate) {
          // to_date should be >= from_date and <= today
          toDateInput.setAttribute('min', fromDate);
        }
      });
    }

    astroForm.addEventListener('submit', ev=>{
      ev.preventDefault();
      const q = Object.fromEntries(new FormData(astroForm).entries());
      loadAstro(q);
    });
  }
});
</script>
@endsection


<script>
document.addEventListener('DOMContentLoaded', () => {
  if (window.L && window._issMapTileLayer) {
    const map  = window._issMap;
    let   tl   = window._issMapTileLayer;
    tl.on('tileerror', () => {
      try {
        map.removeLayer(tl);
      } catch(e) {}
      tl = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution: ''});
      tl.addTo(map);
      window._issMapTileLayer = tl;
    });
  }
});
</script>
