import { $, openDialog } from '../ui';
import { iconify } from '../icons';

const camera = $<HTMLDialogElement>('#moment-camera');
let start: (() => void) | undefined;
export function openCamera() {
  if (!camera) return;
  start ??= setup(camera);
  openDialog(camera.id);
  start();
}

function setup(dialog: HTMLDialogElement) {
  const button = (id: string) => $<HTMLButtonElement>('#' + id, dialog)!;
  const lens = $<HTMLVideoElement>('#lens')!;
  const input = $<HTMLInputElement>('#moment-media-input')!;
  const gallery = $<HTMLInputElement>('#lens-file')!;
  const shutter = button('shutter'),
    flip = button('lens-switch'),
    browse = button('lens-gallery');
  const grid = button('lens-lines'),
    timer = button('lens-timer'),
    audio = button('lens-audio');
  const photo = button('lens-photo'),
    video = button('lens-video'),
    retry = button('lens-retry');
  const hint = $('#lens-hint')!,
    clock = $('#lens-clock')!,
    detail = $('#lens-detail')!;
  let session = 0,
    delay = 0,
    ticker = 0,
    deadline = 0;
  let facing = 'environment',
    movie = false,
    voice = false;
  let stream: MediaStream | undefined, recorder: MediaRecorder | undefined;
  const release = (source?: MediaStream) =>
    source?.getTracks().forEach((track) => track.stop());
  function stop() {
    session++;
    delete hint.dataset.timer;
    clearInterval(ticker);
    clearTimeout(deadline);
    if (recorder?.state === 'recording') recorder.stop();
    recorder = undefined;
    release(stream);
    stream = undefined;
    lens.srcObject = null;
    clock.hidden = true;
    shutter.disabled = true;
    dialog.classList.remove('recording');
  }
  function lock(active: boolean) {
    for (const control of [timer, grid, flip, photo, video, audio, browse])
      control.disabled = active;
  }
  function error(text: string) {
    stop();
    hint.textContent = text;
    button('lens-file-open').hidden = retry.hidden = false;
    lock(false);
  }
  function reflect() {
    photo.setAttribute('aria-pressed', String(!movie));
    video.setAttribute('aria-pressed', String(movie));
    dialog.classList.toggle('video-mode', movie);
    shutter.setAttribute('aria-label', movie ? 'Rekam video' : 'Ambil foto');
    audio.hidden = !movie;
    audio.setAttribute('aria-pressed', String(voice));
    audio.innerHTML =
      '<i data-lucide="' + (voice ? 'mic' : 'mic-off') + '"></i>';
    detail.textContent = movie
      ? 'Maks. 30 detik · ' + (voice ? 'Suara aktif' : 'Tanpa suara')
      : 'Pratinjau sebelum dibagikan · Aktif 24 jam';
    iconify();
  }
  async function connect() {
    stop();
    lock(false);
    reflect();
    const token = session;
    hint.textContent = 'Membuka kamera…';
    button('lens-file-open').hidden = retry.hidden = true;
    if (!navigator.mediaDevices?.getUserMedia) {
      error(
        'Kamera memerlukan HTTPS atau localhost. Kamu tetap bisa memilih dari galeri.',
      );
      return;
    }
    try {
      const source = await navigator.mediaDevices.getUserMedia({
        video: {
          facingMode: { ideal: facing },
          width: { ideal: 1920 },
          height: { ideal: 1080 },
        },
        audio: movie && voice,
      });
      if (session !== token || !dialog.open || document.hidden) {
        release(source);
        return;
      }
      stream = source;
      lens.srcObject = source;
      const track = source.getVideoTracks()[0];
      lens.classList.toggle(
        'front',
        (track.getSettings().facingMode || facing) === 'user',
      );
      track.onended = () => {
        if (token === session)
          error('Kamera terputus. Buka kembali kamera atau pilih dari galeri.');
      };
      await lens.play();
      if (session !== token) return;
      hint.textContent = '';
      if (movie && !window.MediaRecorder) {
        error('Perekam video tidak tersedia. Pilih video dari galeri.');
        return;
      }
      shutter.disabled = false;
    } catch {
      if (session !== token) return;
      if (voice) {
        voice = false;
        reflect();
        error('Mikrofon belum tersedia. Coba lagi tanpa suara.');
      } else
        error(
          'Kamera belum tersedia. Izinkan kamera di browser atau pilih foto dan video dari galeri.',
        );
    }
  }
  function preview(file: File) {
    try {
      const transfer = new DataTransfer();
      transfer.items.add(file);
      input.files = transfer.files;
      input.dispatchEvent(new Event('change'));
      stop();
      dialog.close();
      openDialog('create-moment');
    } catch {
      stop();
      dialog.close();
      openDialog('create-moment');
      input.click();
    }
  }
  async function snapshot(token: number) {
    const canvas = document.createElement('canvas');
    canvas.width = lens.videoWidth;
    canvas.height = lens.videoHeight;
    const ctx = canvas.getContext('2d')!;
    if (lens.classList.contains('front')) {
      ctx.translate(canvas.width, 0);
      ctx.scale(-1, 1);
    }
    ctx.drawImage(lens, 0, 0);
    const image = await new Promise<Blob | null>((resolve) =>
      canvas.toBlob(resolve, 'image/jpeg', 0.91),
    );
    if (token !== session) return;
    if (!image) throw Error();
    preview(new File([image], 'momen.jpg', { type: 'image/jpeg' }));
  }
  function record(token: number) {
    const mime = [
      'video/mp4;codecs=avc3.42E01E,mp4a.40.2',
      'video/webm;codecs=vp8,opus',
      'video/webm',
      'video/mp4',
    ].find((t) => MediaRecorder.isTypeSupported(t));
    if (!mime) throw Error();
    const recording = new MediaRecorder(stream!, {
      mimeType: mime,
      videoBitsPerSecond: 4200000,
    });
    const chunks: Blob[] = [];
    let size = 0;
    recording.ondataavailable = (e) => {
      if (token !== session || !e.data.size) return;
      chunks.push(e.data);
      size += e.data.size;
      if (
        size >= Number(input.dataset.videoLimit) &&
        recording.state === 'recording'
      )
        recording.stop();
    };
    recording.onerror = () => {
      if (session === token)
        error('Perekaman gagal. Coba lagi atau pilih video dari galeri.');
    };
    recording.onstop = () => {
      if (session !== token) return;
      if (!size || size > Number(input.dataset.videoLimit)) {
        error('Video kosong atau terlalu besar. Rekam video lebih pendek.');
        return;
      }
      const ext = mime.includes('mp4') ? 'mp4' : 'webm';
      preview(new File(chunks, 'momen.' + ext, { type: 'video/' + ext }));
    };
    recording.start(500);
    recorder = recording;
    const start = performance.now();
    dialog.classList.add('recording');
    clock.hidden = false;
    clock.textContent = '00:00';
    shutter.disabled = false;
    shutter.setAttribute('aria-label', 'Selesai merekam');
    ticker = window.setInterval(() => {
      clock.textContent =
        '00:' +
        String(Math.floor((performance.now() - start) / 1000)).padStart(2, '0');
    }, 250);
    deadline = window.setTimeout(() => {
      if (recording.state === 'recording') recording.stop();
    }, 30000);
  }
  shutter.onclick = async () => {
    if (recorder) {
      if (recorder.state === 'recording') recorder.stop();
      shutter.disabled = true;
      return;
    }
    if (!stream) return;
    const token = session;
    lock(true);
    shutter.disabled = true;
    hint.dataset.timer = 'true';
    for (let i = delay; i > 0; i--) {
      hint.textContent = String(i);
      await new Promise((res) => setTimeout(res, 1000));
      if (session !== token) return;
    }
    hint.textContent = '';
    delete hint.dataset.timer;
    try {
      if (movie) record(token);
      else await snapshot(token);
    } catch {
      if (session === token)
        error('Tidak bisa merekam media ini. Coba lagi atau gunakan galeri.');
    }
  };
  timer.onclick = () => {
    delay = delay === 0 ? 3 : delay === 3 ? 5 : 0;
    $('span', timer)!.textContent = delay + ' dtk';
    timer.setAttribute('aria-label', 'Pengatur waktu ' + delay + ' detik');
  };
  grid.onclick = () => {
    const lines = $('#lens-grid')!;
    lines.hidden = !lines.hidden;
    grid.setAttribute('aria-pressed', String(!lines.hidden));
  };
  photo.onclick = () => {
    if (movie) {
      movie = false;
      voice = false;
      void connect();
    }
  };
  video.onclick = () => {
    if (!movie) {
      movie = true;
      void connect();
    }
  };
  flip.onclick = () => {
    facing = facing === 'user' ? 'environment' : 'user';
    void connect();
  };
  audio.onclick = () => {
    voice = !voice;
    void connect();
  };
  retry.onclick = connect;
  browse.onclick = () => {
    gallery.value = '';
    gallery.click();
  };
  button('lens-file-open').onclick = () => browse.click();
  gallery.onchange = () => {
    const file = gallery.files?.[0];
    if (file && dialog.open) preview(file);
  };
  $('#retake-moment')!.onclick = () => {
    $<HTMLDialogElement>('#create-moment')!.close();
    openCamera();
  };
  dialog.addEventListener('close', stop);
  window.addEventListener('pagehide', () => {
    stop();
    if (dialog.open) dialog.close();
  });
  document.addEventListener('visibilitychange', () => {
    if (document.hidden && dialog.open)
      error('Kamera dijeda saat kamu meninggalkan halaman.');
  });
  return () => {
    movie = false;
    voice = false;
    void connect();
  };
}
