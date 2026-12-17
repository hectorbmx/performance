import { signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { AuthService } from '../../services/auth.service';
import { WorkoutOfflineService } from '../../services/workout-offline.service';
import { GymPage } from './gym.page';

describe('GYM membership notice', () => {
  it('offers renewal while preserving personal workouts only for an expired membership notice', () => {
    const membershipState = signal('expired');
    TestBed.configureTestingModule({ providers: [
      provideRouter([]),
      { provide: AuthService, useValue: {
        client: () => ({ is_active: true }), membershipState, coachServiceAllowed: () => false,
      } },
      { provide: WorkoutOfflineService, useValue: { migrationNotice: () => null } },
    ] });
    const fixture = TestBed.createComponent(GymPage);
    const root: HTMLElement = fixture.nativeElement;
    fixture.detectChanges();
    expect(root.querySelector('.membership-notice h2')?.textContent).toContain('venció');
    root.querySelector<HTMLButtonElement>('.membership-notice button')!.click();
    fixture.detectChanges();
    expect(root.querySelector('.membership-notice h2')).toBeNull();
    expect(root.querySelector('.membership-notice a')?.getAttribute('href')).toBe('/subscription-history');
    expect(root.querySelectorAll('.gym-card').length).toBe(3);
    for (const state of ['active', 'pending_payment', 'no_coach']) {
      membershipState.set(state);
      fixture.detectChanges();
      expect(root.querySelector('.membership-notice')).toBeNull();
    }
  });
});
