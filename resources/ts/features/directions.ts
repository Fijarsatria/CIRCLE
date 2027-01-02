import { LngLatBounds, type Map as GLMap, type Marker } from 'maplibre-gl';
import { $ } from '../ui';
import {
  meters,
  duration,
  arrival,
  project,
  instruction,
  heading,
} from './guidance';
import { routePicker } from './route-options';
import { readTravel, saveTravel, type Route } from './route-session';
import {
  hidePanel,
  line,
  clearLine,
  motion,
  distance,
  pin,
  type Point,
} from './map-tools';

export function mountDirections(map: GLMap) {
  const routeColor =
    getComputedStyle(document.documentElement)
      .getPropertyValue('--brand')
      .trim() || '#7434e2';
  const bar = $('#route-bar')!;
  const context = $('#route-context')!;
  const symbol = $('.guide-symbol', bar)!;
  const meter = $<HTMLProgressElement>('#route-progress')!;
  const modeArrow =
    '<svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 2 28 29 16 23 4 29Z" fill="currentColor" stroke="white" stroke-width="2.4" stroke-linejoin="round"/></svg>';
  const step = $('#route-step')!;
  const summary = $('#route-summary')!;
  const start = $<HTMLButtonElement>('#route-start')!;
  const follow = $('#route-follow')!;
  let latest: Point | undefined;
  let following = false;
  function center() {
    if (!latest) return;
    following = true;
    follow.hidden = true;
    map.easeTo({ center: latest, zoom: 17, duration: motion() ? 800 : 0 });
  }
  follow.onclick = center;
  function explore() {
    if (watch === undefined) return;
    following = false;
    follow.hidden = false;
  }
  map.on('dragstart', explore);
  map.on('zoomstart', (e) => {
    if (e.originalEvent) explore();
  });
  map.on('rotatestart', (e) => {
    if (e.originalEvent) explore();
  });
  let destination: Point;
  let title = '';
  let route: Route | undefined;
  let remaining: number[] = [];
  let moveFrame = 0;
  let mode = '';
  const recalc = $('#route-recalculate')!;
  function persist() {
    if (route)
      saveTravel({
        route,
        title,
        destination,
        mode,
        progress,
        started: watch !== undefined,
        time: Date.now(),
      });
  }
  function glide(to: Point) {
    if (!dot) return;
    cancelAnimationFrame(moveFrame);
    const { lng, lat } = dot.getLngLat();
    if (!motion() || distance([lng, lat], to) > 300) {
      dot.setLngLat(to);
      return;
    }
    const begin = performance.now();
    const animate = (time: number) => {
      const t = Math.max(0, Math.min(1, (time - begin) / 850));
      dot?.setLngLat([lng + (to[0] - lng) * t, lat + (to[1] - lat) * t]);
      if (t < 1) moveFrame = requestAnimationFrame(animate);
    };
    moveFrame = requestAnimationFrame(animate);
  }
  let frame = 0,
    watch: number | undefined;
  let dot: Marker | undefined, goal: Marker | undefined;
  let progress = 0;
  function end() {
    saveTravel(null);
    meter.hidden = true;
    meter.value = 0;
    symbol.dataset.turn = 'straight';
    latest = undefined;
    following = false;
    follow.hidden = true;
    recalc.hidden = true;
    cancelAnimationFrame(moveFrame);
    cancelAnimationFrame(frame);
    if (watch !== undefined) navigator.geolocation.clearWatch(watch);
    watch = undefined;
    dot?.remove();
    goal?.remove();
    route = undefined;
    bar.hidden = true;
    clearLine(map, 'guide');
    clearLine(map, 'covered');
    start.hidden = false;
    progress = 0;
  }
  $('#route-end')!.onclick = end;
  // Pindah halaman menjeda GPS. Hanya tombol tutup yang menghapus rute.
  window.addEventListener('pagehide', () => {
    if (watch !== undefined) navigator.geolocation.clearWatch(watch);
    watch = undefined;
    cancelAnimationFrame(moveFrame);
    cancelAnimationFrame(frame);
  });
  function draw(data: Route, restore = false) {
    hidePanel();
    bar.hidden = false;
    symbol.dataset.turn = 'straight';
    context.textContent = mode + ' · Tiba ' + arrival(data.summary.duration);
    step.textContent = title;
    summary.textContent =
      meters(data.summary.distance) +
      ' · ' +
      duration(data.summary.duration) +
      ' · © openrouteservice';
    const pts = data.points;
    const bounds = new LngLatBounds();
    pts.forEach((point) => bounds.extend(point));
    map.fitBounds(bounds, {
      padding: {
        left: 42,
        top: 68,
        right: 68,
        bottom: Math.min(
          Math.round(map.getContainer().clientHeight * 0.44),
          map.getContainer().clientHeight - bar.offsetTop + 28,
        ),
      },
      maxZoom: 17,
      duration: motion() ? 550 : 0,
      pitch: map.getPitch(),
    });
    dot = pin(map, pts[0], 'guide-arrow', 'Posisi saya', modeArrow);
    dot.setRotationAlignment('map').setRotation(heading(pts[0], pts[1]));
    goal = pin(map, pts.at(-1)!, 'nav-goal', title, '⚑');
    const d = [0];
    for (let i = 1; i < pts.length; i++)
      d.push(d[i - 1] + distance(pts[i - 1], pts[i]));
    remaining = d.map((v) => d.at(-1)! - v);
    if (restore) {
      line(map, 'guide', pts, routeColor, 7);
      if (progress > 0)
        line(map, 'covered', pts.slice(0, progress + 1), '#897e9e', 7);
      return;
    }
    const begin = performance.now() + (motion() ? 580 : 0);
    function animate(t: number) {
      const f = motion() ? Math.max(0, Math.min(1, (t - begin) / 1900)) : 1;
      const target = f * d.at(-1)!;
      let i = 1;
      while (i < pts.length - 1 && d[i] < target) i++;
      const ratio = (target - d[i - 1]) / Math.max(0.0001, d[i] - d[i - 1]);
      const head = pts[i].map(
        (n, k) => pts[i - 1][k] + (n - pts[i - 1][k]) * ratio,
      ) as Point;
      line(map, 'guide', [...pts.slice(0, i), head], routeColor, 7);
      dot?.setLngLat(head).setRotation(heading(pts[i - 1], pts[i]));
      if (f < 1) frame = requestAnimationFrame(animate);
      else dot?.setLngLat(pts[0]).setRotation(heading(pts[0], pts[1]));
    }
    frame = requestAnimationFrame(animate);
  }
  function locate(fix: GeolocationPosition) {
    if (!route || document.hidden || watch === undefined) return;
    if (fix.coords.accuracy > 60) {
      step.textContent = 'Menunggu GPS lebih akurat';
      return;
    }
    const here: Point = [fix.coords.longitude, fix.coords.latitude];
    const { points } = route;
    const { gap: nearest, index: best } = project(points, here, progress);
    const bearing = Number.isFinite(fix.coords.heading)
      ? fix.coords.heading!
      : heading(points[best], points[best + 1]);
    dot?.setRotation(bearing);
    latest = here;
    glide(here);
    if (following)
      map.easeTo({
        center: here,
        zoom: 17,
        pitch: map.getPitch(),
        bearing: fix.coords.heading ?? map.getBearing(),
        duration: motion() ? 900 : 0,
      });
    // Saat posisi terlalu jauh dari rute, pertahankan kemajuan terakhir
    // sampai pengguna kembali ke jalur atau memilih hitung ulang.
    recalc.hidden = nearest <= 80;
    if (nearest > 80) {
      context.textContent = title;
      summary.textContent = 'Hitung ulang dari posisimu';
      step.textContent = 'Di luar rute';
      return;
    }
    if (progress !== best) {
      progress = best;
      persist();
    }
    line(
      map,
      'covered',
      [...points.slice(0, progress + 1), here],
      '#897e9e',
      7,
    );
    // remaining berisi jarak dari tiap titik rute ke tujuan dalam meter.
    // Tambahkan jarak ke titik berikutnya, lalu perkirakan sisa waktu
    // dari proporsi jarak terhadap durasi awal rute.
    const left = remaining[progress + 1] + distance(here, points[progress + 1]);
    const fraction = Math.min(1, left / Math.max(1, remaining[0]));
    const seconds = route.summary.duration * fraction;
    const turn = instruction(route, progress, left, remaining);
    meter.hidden = false;
    meter.value = 1 - fraction;
    symbol.dataset.turn = turn.icon;
    context.textContent = meters(turn.until) + ' · ' + title;
    step.textContent = turn.text;
    summary.textContent =
      meters(left) +
      ' lagi · ' +
      duration(seconds) +
      ' · Tiba ' +
      arrival(seconds);
    if (distance(here, points.at(-1)!) < Math.max(20, fix.coords.accuracy)) {
      meter.value = 1;
      symbol.dataset.turn = 'finish';
      context.textContent = 'Perjalanan selesai';
      step.textContent = 'Dekat tujuan · ' + title;
      follow.hidden = true;
      saveTravel(null);
      summary.textContent =
        'Periksa titik akhir di sekitar kamu · © openrouteservice';
      if (watch !== undefined) navigator.geolocation.clearWatch(watch);
      watch = undefined;
    }
  }
  function beginNavigation() {
    if (!route) return;
    cancelAnimationFrame(frame);
    line(map, 'guide', route.points, routeColor, 7);
    dot?.setLngLat(latest ?? route.points[0]);
    center();
    start.hidden = true;
    step.textContent = 'Menunggu GPS…';
    const current = route;
    watch = navigator.geolocation.watchPosition(
      (fix) => {
        if (current === route) locate(fix);
      },
      () => {
        if (current !== route) return;
        step.textContent = 'GPS tidak tersedia. Periksa izin lokasi.';
      },
      { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 },
    );
    persist();
  }
  start.onclick = beginNavigation;
  map.on('style.load', () => {
    if (route) {
      line(map, 'guide', route.points, routeColor, 7);
      if (progress > 0)
        line(map, 'covered', route.points.slice(0, progress + 1), '#897e9e', 7);
    }
  });
  const pick = routePicker((data, from, to, name, chosen) => {
    end();
    destination = to;
    title = name;
    mode = chosen;
    route = data;
    latest = from;
    draw(route);
    persist();
  });
  recalc.onclick = () => void pick(destination, title);
  function restore() {
    const saved = readTravel();
    if (!saved) {
      if (route) end();
      return;
    }
    if (route) end();
    ({ title, mode, destination, progress, route } = saved);
    latest = route.points[progress] || route.points[0];
    draw(route, true);
    if (saved.started) beginNavigation();
    else persist();
  }
  if (map.isStyleLoaded()) restore();
  else
    map.once('style.load', () => {
      if (!route) restore();
    });
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) restore();
  });
  return (point: Point, name: string) => void pick(point, name);
}
