import { CommonModule } from '@angular/common';
import { AuthService } from './services/auth.service';
import { WorkoutOfflineService } from './services/workout-offline.service';
import { Component, OnInit, OnDestroy, effect, untracked, inject, signal } from '@angular/core';
import { SeriesRestService, clockText } from './services/series-rest.service';
import { IonApp, IonRouterOutlet } from '@ionic/angular/standalone';
import { NavigationEnd, Router } from '@angular/router';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { AppearanceService } from './services/appearance.service';
import { ToastController } from '@ionic/angular/standalone';
import { PushRegistrationService } from './services/push-registration.service';
import { App, URLOpenListenerEvent } from '@capacitor/app';
import { Preferences } from '@capacitor/preferences';

@Component({
  selector: 'app-root',
  templateUrl: 'app.component.html',
  styleUrls: ['./app.component.scss'],
  imports: [CommonModule, IonApp, IonRouterOutlet],
})
export class AppComponent implements OnInit, OnDestroy { // Añade implements OnInit por buena práctica
  readonly workoutSync = inject(WorkoutOfflineService);
  readonly auth = inject(AuthService);
  readonly rest = inject(SeriesRestService);
  readonly clock = clockText;
  readonly showRestShortcut = signal(false);
  openRest() {
    const timer = this.rest.active();
    if (!timer) return;
    this.rest.expanded.set(true);
    if (timer.execution.startsWith('lifting:')) {
      void this.router.navigate(['/training-details', timer.execution.slice('lifting:'.length)]);
      return;
    }
    void this.router.navigate(['/workout-recorder'], {queryParams:{execution:timer.execution}});
  }
  private foregroundHandle?: {remove:()=>Promise<void>};
  private readonly refreshAuth = () => { void this.auth.revalidateSession().catch(()=>undefined); };
  async retrySession():Promise<void>{await this.auth.revalidateSession();}
  async closeSession():Promise<void>{try{await this.auth.logout();}finally{await this.router.navigateByUrl('/login',{replaceUrl:true});}}
  ngOnDestroy():void {
    window.removeEventListener('online',this.refreshAuth);window.removeEventListener('focus',this.refreshAuth);
    window.removeEventListener('app:membership-expired',this.handleMembershipExpired);
    void this.foregroundHandle?.remove();
  }
  private handlingMembershipExpired = false;

  constructor(
    private router: Router,
    private toastCtrl: ToastController,
    private pushRegistration: PushRegistrationService,
  ) {
    const appearance = inject(AppearanceService);
    effect(() => {
      const status = this.auth.sessionState();
      if (status === 'anonymous') { untracked(() => this.rest.clear()); return; }
      if (status !== 'authenticated' && status !== 'offline') return;
      const context = this.auth.context();
      untracked(() => {
        if (context?.user_app_id) this.rest.recoverAccount(context);
        else this.rest.clear();
      });
    });
    appearance.setRoute(router.url);
    router.events.pipe(takeUntilDestroyed()).subscribe(event => {
      if (event instanceof NavigationEnd) {
        appearance.setRoute(event.urlAfterRedirects);
        this.showRestShortcut.set(/^\/(tabs|account|training-details|workout-progress|workout-builder|timer|user-profile)(?:[/?#]|$)/.test(event.urlAfterRedirects));
      }
    });
  }

  ngOnInit() {
    window.addEventListener('app:membership-expired', this.handleMembershipExpired);
    window.addEventListener('online',this.refreshAuth);window.addEventListener('focus',this.refreshAuth);
    void App.addListener('appStateChange',state=>{if(state.isActive)this.refreshAuth();}).then(handle=>{this.foregroundHandle=handle;});
    this.pushRegistration.init();
    void this.installDeepLinkListener();
  }

  private async installDeepLinkListener(): Promise<void> {
    const launchUrl = await App.getLaunchUrl();
    if (launchUrl?.url) {
      await this.handleDeepLinkUrl(launchUrl.url);
    }

    await App.addListener('appUrlOpen', async (event: URLOpenListenerEvent) => {
      await this.handleDeepLinkUrl(event.url);
    });
  }

  private async handleDeepLinkUrl(url: string): Promise<void> {
    const target = this.parseDeepLink(url);

    if (!target) {
      return;
    }

    if (target.email) {
      await Preferences.set({ key: 'login_email', value: target.email });
    }

    if (target.path === 'subscription-history') {
      if (target.stripe) {
        await Preferences.set({ key: 'membership_checkout_result', value: target.stripe });
      }

      await this.router.navigateByUrl('/subscription-history', { replaceUrl: true });
      return;
    }

    await this.router.navigateByUrl('/login', { replaceUrl: true });
  }

  private parseDeepLink(url: string): { email?: string; path?: string; stripe?: string } | null {
    try {
      const parsed = new URL(url);
      const opensLogin =
        parsed.protocol === 'com.app33performance:' &&
        (parsed.hostname === 'login' || parsed.pathname.replace('/', '') === 'login');
      const opensMembershipHistory =
        parsed.protocol === 'com.app33performance:' &&
        (parsed.hostname === 'subscription-history' || parsed.pathname.replace('/', '') === 'subscription-history');

      if (!opensLogin && !opensMembershipHistory) {
        return null;
      }

      return {
        email: parsed.searchParams.get('email') || undefined,
        path: opensMembershipHistory ? 'subscription-history' : 'login',
        stripe: opensMembershipHistory ? parsed.searchParams.get('stripe') || undefined : undefined,
      };
    } catch {
      return null;
    }
  }

  private handleMembershipExpired = async (event: Event) => {
    if (this.handlingMembershipExpired || this.router.url === '/login') {
      return;
    }

    this.handlingMembershipExpired = true;

    const detail = (event as CustomEvent<{ message?: string }>).detail;
    const toast = await this.toastCtrl.create({
      message: detail?.message || 'Tu membresia vencio. Renueva para continuar.',
      duration: 2600,
      position: 'top',
      color: 'warning',
      buttons: [{ text: 'OK', role: 'cancel' }],
    });

    await toast.present();
    await this.router.navigateByUrl('/subscription-history', { replaceUrl: true });

    setTimeout(() => {
      this.handlingMembershipExpired = false;
    }, 800);
  };

}
