import { computed, DestroyRef, inject, Injectable, signal } from '@angular/core';
import { Capacitor } from '@capacitor/core';
import { Haptics } from '@capacitor/haptics';
import { LocalNotifications } from '@capacitor/local-notifications';
import { authStorageKey, AUTH_API_SCOPE } from './auth-storage';
import { assignedOwner, personalOwner } from './workout-offline.migration';
import type { AuthContext } from './auth.service';
import type { LocalExecution } from './workout-offline.store';

const alarmId = 731290;
const key = authStorageKey('series-rest-v1');
const native = Capacitor.isPluginAvailable('LocalNotifications');

export function restPlan(session: LocalExecution, setId: string) {
  const all = session.execution.prescription.content.sections.flatMap(section =>
    section.exercises.flatMap(exercise => exercise.sets.map(set => ({exercise, set}))));
  const i = all.findIndex(item => item.set.uuid === setId);
  if (i < 0 || session.records[setId] || session.execution.status !== 'in_progress') return null;
  const seconds = all[i].set.prescribed.rest_seconds ?? 120;
  const next = [...all.slice(i + 1), ...all.slice(0, i)].find(item => !session.records[item.set.uuid]);
  if (!next || seconds <= 0) return null;
  return { seconds, next: next.set.uuid };
}

export interface Rest {
  owner: string;
  execution: string;
  set: string;
  next: string;
  seconds: number;
  target: number;
  started: number;
  pausedAt: number | null;
  notified: boolean;
}

export function clockText(seconds: number): string {
  const absolute = Math.abs(seconds);
  return (seconds < 0 ? '+' : '') + String(Math.floor(absolute / 60)).padStart(2,'0') + ':' + String(absolute % 60).padStart(2,'0');
}

function read<T>(name: string, fallback: T): T {
  try { return JSON.parse(localStorage.getItem(name) ?? 'null') ?? fallback; }
  catch { return fallback; }
}

@Injectable({providedIn:'root'})
export class SeriesRestService {
  readonly enabled = signal(read(key + '.enabled', true));
  readonly sound = signal(read(key + '.sound', true));
  readonly native = native;
  readonly alerts = signal(read(key + '.alerts', false));
  readonly notice = signal('');
  readonly active = signal<Rest | null>(null);
  readonly expanded = signal(false);
  readonly visibleLifting = signal<string | null>(null);
  private now = signal(Date.now());
  private interval?: ReturnType<typeof setInterval>;
  private audio?: AudioContext;
  private scheduling = Promise.resolve();
  readonly elapsed = computed(() => {
    const r = this.active();
    return r ? Math.max(0, Math.floor(((r.pausedAt ?? this.now()) - r.started) / 1000)) : 0;
  });
  readonly remaining = computed(() => (this.active()?.target ?? 0) - this.elapsed());

  constructor() {
    const refresh = () => this.tick();
    document.addEventListener('visibilitychange', refresh);
    inject(DestroyRef).onDestroy(() => {
      clearInterval(this.interval);
      document.removeEventListener('visibilitychange', refresh);
      void this.audio?.close();
    });
  }

  private write(name: string, value: unknown) {
    try { localStorage.setItem(name, JSON.stringify(value)); }
    catch { this.notice.set('No se pudo conservar el temporizador en este dispositivo.'); }
  }

  configure(option: 'enabled' | 'sound' | 'alerts', value: boolean) {
    this[option].set(value);
    this.write(key + '.' + option, value);
    if (option === 'enabled' && !value) this.clear();
    else this.schedule();
  }

  async allowAlerts(value: boolean) {
    this.notice.set('');
    if (value && native) {
      try { value = (await LocalNotifications.requestPermissions()).display === 'granted'; }
      catch { value = false; }
      if (!value) this.notice.set('Activa las notificaciones en los ajustes del dispositivo.');
    }
    this.configure('alerts', value);
  }

  prepareAudio() {
    if (!this.sound() || !this.enabled() || typeof AudioContext === 'undefined') return;
    try {
      this.audio ??= new AudioContext();
      void this.audio.resume().catch(() => {});
    } catch { /* Vibration and the visual cue still work. */ }
  }

  start(owner: string, execution: string, set: string, plan: { seconds: number; next: string }) {
    if (!this.enabled()) return;
    const started = Date.now();
    this.run({owner, execution, set, ...plan, started, target:plan.seconds, pausedAt:null, notified:false});
  }

  recoverAccount(context: AuthContext) {
    const r = this.active() ?? read<Rest | null>(key, null);
    if (!r) return;
    const personal = personalOwner(AUTH_API_SCOPE, context.user_app_id);
    const assigned = context.client_id && context.coach_id
      ? assignedOwner(AUTH_API_SCOPE, context.user_app_id, [context.client_id, context.coach_id]) : null;
    if (r.owner !== personal && r.owner !== assigned) { this.clear(); return; }
    this.restore(r.owner, r.execution);
  }

  restore(owner: string, execution: string) {
    if (this.active() || !this.enabled()) return;
    const r = read<Rest | null>(key, null);
    if (r?.owner !== owner || r.execution !== execution || !Number.isFinite(r.started)) return;
    if (Date.now() - r.started > 172800000) { this.clear(); return; }
    if (r.pausedAt === null && Date.now() >= r.started + r.target * 1000) r.notified = true;
    this.run(r);
  }

  private run(r: Rest) {
    clearInterval(this.interval);
    this.now.set(Date.now());
    this.update(r);
    this.expanded.set(true);
    this.interval = setInterval(() => this.tick(), 500);
  }

  private update(r: Rest) {
    this.active.set(r);
    this.write(key, r);
    this.schedule();
  }

  private tick() {
    const r = this.active();
    if (!r || r.pausedAt !== null) return;
    this.now.set(Date.now());
    if (this.elapsed() > 172800) { this.clear(); return; }
    if (this.remaining() > 0 || r.notified) return;
    this.active.set({...r, notified:true});
    this.write(key, this.active());
    if (document.hidden || this.remaining() < -3) return;
    if (Capacitor.isNativePlatform()) void Haptics.vibrate({duration:350}).catch(() => {});
    else navigator.vibrate?.([150, 80, 150]);
    const ctx = this.audio;
    if (this.sound() && ctx && ctx.state === 'running') {
      const tone = ctx.createOscillator(), gain = ctx.createGain();
      tone.frequency.value = 880;
      gain.gain.setValueAtTime(.16, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(.001, ctx.currentTime + .55);
      tone.connect(gain).connect(ctx.destination);
      tone.start(); tone.stop(ctx.currentTime + .56);
    }
  }

  adjust(delta: number) {
    const r = this.active();
    if (!r) return;
    const target = Math.max(this.elapsed(), r.target) + delta;
    const done = target <= this.elapsed();
    const resumed = done && r.pausedAt !== null ? Date.now() - r.pausedAt : 0;
    this.update({...r, target: Math.max(this.elapsed(), target), notified: r.notified && done,
      started: r.started + resumed, pausedAt: done ? null : r.pausedAt});
    this.tick();
  }

  togglePause() {
    const r = this.active();
    if (!r || this.remaining() <= 0) return;
    const now = Date.now();
    this.now.set(now);
    this.update(r.pausedAt === null ? {...r, pausedAt: now} :
      {...r, started: r.started + now - r.pausedAt, pausedAt:null});
  }

  clear() {
    clearInterval(this.interval);
    this.active.set(null);
    this.expanded.set(false);
    this.write(key, null);
    this.schedule();
  }

  private schedule() {
    if (!native) return;
    this.scheduling = this.scheduling.then(async () => {
      await LocalNotifications.cancel({notifications:[{id:alarmId}]});
      const r = this.active();
      if (!this.alerts() || !r || r.pausedAt !== null || r.notified) return;
      const at = new Date(r.started + r.target * 1000);
      if (at.getTime() <= Date.now()) return;
      await LocalNotifications.schedule({notifications:[{
        id: alarmId, title:'Descanso terminado', body:'Todo listo para la siguiente serie.',
        schedule:{at, allowWhileIdle:true}, silent:true,
      }]});
    }).catch(() => this.notice.set('No se pudo programar el aviso en segundo plano.'));
  }
}
