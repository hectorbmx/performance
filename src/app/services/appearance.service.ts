import { DOCUMENT } from '@angular/common';
import { computed, DestroyRef, inject, Injectable, signal } from '@angular/core';
import { Capacitor } from '@capacitor/core';
import { StatusBar, Style } from '@capacitor/status-bar';

export type Appearance = 'light' | 'dark' | 'system';
const preferenceKey = 'coachsaas.mobile.appearance';
const accessRoute = /^\/(?:login|register|verify-email|recover-password)(?:[/?#;]|$)/;

@Injectable({ providedIn: 'root' })
export class AppearanceService {
  private readonly document = inject(DOCUMENT);
  private readonly window = this.document.defaultView;
  private readonly media = this.window?.matchMedia?.('(prefers-color-scheme: dark)');
  private readonly systemDark = signal(this.media?.matches === true);
  private readonly enabled = signal(false);
  private readonly selection = signal<Appearance>(this.readPreference());
  readonly preference = this.selection.asReadonly();
  readonly dark = computed(() => this.enabled() &&
    (this.selection() === 'dark' || (this.selection() === 'system' && this.systemDark())));
  private applied?: boolean;

  constructor() {
    const onChange = (event: MediaQueryListEvent) => {
      this.systemDark.set(event.matches);
      this.apply();
    };
    this.media?.addEventListener('change', onChange);
    inject(DestroyRef).onDestroy(() => this.media?.removeEventListener('change', onChange));
  }

  setRoute(url: string): void {
    this.enabled.set(url !== '/' && !accessRoute.test(url));
    this.apply();
  }

  toggle(): void {
    this.setPreference(this.dark() ? 'light' : 'dark');
  }

  setPreference(value: Appearance): void {
    this.selection.set(value);
    this.apply();
    try {
      this.window?.localStorage.setItem(preferenceKey, value);
    } catch {
      // Keep the selection in memory when storage is unavailable.
    }
  }

  private readPreference(): Appearance {
    try {
      const value = this.window?.localStorage.getItem(preferenceKey);
      return value === 'dark' || value === 'system' ? value : 'light';
    } catch {
      return 'light';
    }
  }

  private apply(): void {
    const dark = this.dark();
    if (dark === this.applied) return;
    this.applied = dark;
    this.document.documentElement.classList.toggle('ion-palette-dark', dark);
    if (Capacitor.isPluginAvailable('StatusBar')) {
      void StatusBar.setStyle({ style: dark ? Style.Dark : Style.Light }).catch(() => {});
    }
  }
}
