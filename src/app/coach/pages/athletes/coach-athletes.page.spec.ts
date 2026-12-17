import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { AppearanceService } from '../../../services/appearance.service';
import { CoachAthletesService } from '../../../services/coach-athletes.service';
import { CoachAthletesPage } from './coach-athletes.page';

describe('Coach appearance', () => {
  it('uses the athlete preference and updates the coach dashboard in both themes', async () => {
    TestBed.configureTestingModule({
      providers: [provideRouter([]), { provide: CoachAthletesService, useValue: {} }],
    });
    const theme = TestBed.inject(AppearanceService);
    const previous = theme.preference();
    try {
      theme.setRoute('/tabs/tab1');
      theme.setPreference('dark');
      theme.setRoute('/coach/athletes');
      const fixture = TestBed.createComponent(CoachAthletesPage);
      fixture.detectChanges();
      const root: HTMLElement = fixture.nativeElement;
      await root.querySelector('ion-content')!.getScrollElement();
      const toggle = root.querySelector<HTMLButtonElement>('ion-header app-appearance-toggle button')!;
      const card = root.querySelector('.hero-stat')!;
      const title = root.querySelector('.hero')!;
      expect(getComputedStyle(card).backgroundColor).toBe('rgb(28, 28, 30)');
      expect(getComputedStyle(title).color).toBe('rgb(242, 242, 247)');
      toggle.click();
      fixture.detectChanges();
      expect(getComputedStyle(card).backgroundColor).toBe('rgb(255, 255, 255)');
      expect(getComputedStyle(title).color).toBe('rgb(16, 23, 44)');
      expect(toggle.getAttribute('aria-label')).toBe('Cambiar a modo oscuro');
      theme.setRoute('/tabs/tab1');
      expect(theme.dark()).toBeFalse();
    } finally {
      theme.setPreference(previous);
      theme.setRoute('/login');
    }
  });
});
