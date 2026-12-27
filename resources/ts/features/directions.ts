import { LngLatBounds, type Map as GLMap, type Marker } from 'maplibre-gl';
import { api } from '../http';
import { $, $$, openDialog } from '../ui';
import { readPosition } from './location';
import {
  hidePanel,
  line,
  clearLine,
  motion,
  distance,
  pin,
  type Point,
} from './map-tools';
type Route = {
  points: Point[];
  summary: { duration: number; distance: number };
  steps: { instruction: string; way_points: [number, number] }[];
};

export function mountDirections(map: GLMap) {
  const bar = $('#route-bar')!;
  const sheet = $<HTMLDialogElement>('#route-options')!;
  const status = $('#route-status')!;
  const help = status.textContent;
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
  let navigatingTo = '';
  const recalc = $('#route-recalculate')!;
  recalc.onclick = () => {
    end();
    title = navigatingTo;
    $('#route-dest')!.textContent = title;
    status.textContent = help;
    openDialog('route-options');
  };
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
  let generation = 0,
    progress = 0;
  function end() {
    generation++;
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
  window.addEventListener('pagehide', end);
  const length = (d: number) =>
    d < 1000 ? Math.round(d) + ' m' : (d / 1000).toFixed(1) + ' km';
  function draw(data: Route) {
    hidePanel();
    bar.hidden = false;
    navigatingTo = title;
    step.textContent = title;
    summary.textContent =
      length(data.summary.distance) +
      ' · ±' +
      Math.max(1, Math.round(data.summary.duration / 60)) +
      ' menit · © openrouteservice';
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
    dot = pin(map, pts[0], 'nav-dot', 'Posisi awal', '');
    goal = pin(map, pts.at(-1)!, 'nav-goal', title, '⚑');
    const d = [0];
    for (let i = 1; i < pts.length; i++)
      d.push(d[i - 1] + distance(pts[i - 1], pts[i]));
    remaining = d.map((v) => d.at(-1)! - v);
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
      line(map, 'guide', [...pts.slice(0, i), head], '#7434e2', 7);
      dot?.setLngLat(head);
      if (f < 1) frame = requestAnimationFrame(animate);
      else dot?.setLngLat(pts[0]);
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
    const { points, steps } = route;
    let nearest = Infinity,
      best = progress;
    for (let i = Math.max(0, progress - 1); i < points.length - 1; i++) {
      const a = points[i],
        b = points[i + 1];
      const x = b[0] - a[0],
        y = b[1] - a[1];
      const u = Math.max(
        0,
        Math.min(
          1,
          ((here[0] - a[0]) * x + (here[1] - a[1]) * y) / (x * x + y * y || 1),
        ),
      );
      const gap = distance(here, [a[0] + x * u, a[1] + y * u]);
      if (gap < nearest) {
        nearest = gap;
        best = i;
      }
    }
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
    recalc.hidden = nearest <= 80;
    if (nearest > 80) {
      step.textContent = 'Di luar rute';
      return;
    }
    progress = Math.max(progress, best);
    line(
      map,
      'covered',
      [...points.slice(0, progress + 1), here],
      '#897e9e',
      7,
    );
    const next = steps.find((s) => s.way_points[1] > progress);
    step.textContent = next?.instruction || navigatingTo;
    const left = remaining[progress + 1] + distance(here, points[progress + 1]);
    summary.textContent =
      length(left) +
      ' tersisa · ±' +
      Math.max(
        1,
        Math.round(
          (route.summary.duration * left) / Math.max(1, remaining[0]) / 60,
        ),
      ) +
      ' menit · © openrouteservice';
    if (distance(here, points.at(-1)!) < Math.max(20, fix.coords.accuracy)) {
      step.textContent = 'Dekat tujuan · ' + navigatingTo;
      summary.textContent =
        'Periksa titik akhir di sekitar kamu · © openrouteservice';
      if (watch !== undefined) navigator.geolocation.clearWatch(watch);
      watch = undefined;
    }
  }
  start.onclick = () => {
    if (!route) return;
    cancelAnimationFrame(frame);
    line(map, 'guide', route.points, '#7434e2', 7);
    dot?.setLngLat(latest ?? route.points[0]);
    center();
    start.hidden = true;
    step.textContent = 'Menunggu GPS…';
    watch = navigator.geolocation.watchPosition(
      locate,
      () => {
        step.textContent = 'GPS tidak tersedia. Periksa izin lokasi.';
      },
      { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 },
    );
  };
  map.on('style.load', () => {
    if (route) {
      line(map, 'guide', route.points, '#7434e2', 7);
      if (progress > 0)
        line(map, 'covered', route.points.slice(0, progress + 1), '#897e9e', 7);
    }
  });
  const controls = $$<HTMLButtonElement>('[data-route-mode]');
  function loading(active: boolean) {
    sheet.setAttribute('aria-busy', String(active));
    controls.forEach((b) => (b.disabled = active));
  }
  for (const button of controls)
    button.onclick = async () => {
      end();
      const task = generation;
      loading(true);
      try {
        status.textContent = 'Mencari posisi awal…';
        const { coords } = await readPosition();
        if (task !== generation || !sheet.open) return;
        if (coords.accuracy > 100)
          throw Error('Gunakan GPS presisi untuk menentukan titik awal.');
        if (
          coords.accuracy <= 30 &&
          distance([coords.longitude, coords.latitude], destination) < 15
        ) {
          status.textContent =
            'Kamu sudah di dekat tujuan. Periksa titiknya di peta.';
          return;
        }
        status.textContent = 'Menghitung rute…';
        const result = await api<Route>('/api/directions', 'POST', {
          profile: button.dataset.routeMode,
          from: [coords.longitude, coords.latitude],
          to: destination,
        });
        if (task !== generation || !sheet.open) return;
        if (result.points.length < 2 || result.summary.distance < 1)
          throw Error('Lokasi awal dan tujuan berada di titik rute yang sama.');
        sheet.close();
        latest = [coords.longitude, coords.latitude];
        route = result;
        draw(result);
      } catch (error) {
        if (task !== generation || !sheet.open) return;
        status.textContent =
          error instanceof Error
            ? error.message
            : 'Periksa izin GPS lalu coba lagi.';
      } finally {
        if (task === generation) loading(false);
      }
    };
  sheet.addEventListener('close', () => {
    generation++;
    loading(false);
  });
  return (point: Point, name: string) => {
    end();
    destination = point;
    title = name;
    status.textContent = help;
    $('#route-dest')!.textContent = name;
    openDialog('route-options');
  };
}
