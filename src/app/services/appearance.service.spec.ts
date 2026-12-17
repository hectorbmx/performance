import { TestBed } from '@angular/core/testing';
import { AppearanceService } from './appearance.service';
import { AppearanceToggleComponent } from '../components/appearance-toggle.component';

describe('AppearanceService', () => {
  const key = 'coachsaas.mobile.appearance';
  const root = document.documentElement.classList;
  let change: (event: { matches: boolean }) => void;
  let service: AppearanceService;

  beforeEach(() => {
    localStorage.removeItem(key);
    spyOn(window, 'matchMedia').and.returnValue({
      matches: true,
      addEventListener: (_: string, listener: typeof change) => { change = listener; },
      removeEventListener: () => {},
    } as unknown as MediaQueryList);
    service = TestBed.inject(AppearanceService);
    service.setRoute('/tabs');
  });

  afterEach(() => {
    root.remove('ion-palette-dark');
    localStorage.removeItem(key);
  });

  it('starts light even on dark devices and saves the button selection', () => {
    expect(service.dark()).toBeFalse();
    const fixture = TestBed.createComponent(AppearanceToggleComponent);
    fixture.detectChanges();
    fixture.nativeElement.querySelector('button').click();
    expect(root.contains('ion-palette-dark')).toBeTrue();
    expect(localStorage.getItem(key)).toBe('dark');
    TestBed.resetTestingModule();
    expect(TestBed.inject(AppearanceService).preference()).toBe('dark');
  });

  it('follows device changes only in automatic mode', () => {
    service.setPreference('system');
    expect(service.dark()).toBeTrue();
    change({ matches: false });
    expect(service.dark()).toBeFalse();
    service.setPreference('light');
    change({ matches: true });
    expect(service.dark()).toBeFalse();
  });

  it('shares theme changes between athlete and coach in both directions', () => {
    service.setRoute('/tabs/tab1');
    service.toggle();
    service.setRoute('/login');
    expect(root.contains('ion-palette-dark')).toBeFalse();
    service.setRoute('/coach/athletes');
    expect(root.contains('ion-palette-dark')).toBeTrue();
    service.toggle();
    service.setRoute('/tabs/library');
    expect(root.contains('ion-palette-dark')).toBeFalse();
    expect(service.preference()).toBe('light');
  });

  it('keeps access pages light without losing the selection', () => {
    service.setPreference('dark');
    for (const route of ['/login?next=/tabs', '/register', '/verify-email', '/recover-password']) {
      service.setRoute(route);
      expect(service.dark()).toBeFalse();
    }
    service.setRoute('/coach');
    expect(service.dark()).toBeTrue();
  });
});
