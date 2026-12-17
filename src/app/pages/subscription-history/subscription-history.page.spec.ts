import { ComponentFixture, TestBed } from '@angular/core/testing';
import { SubscriptionHistoryPage } from './subscription-history.page';
import { provideRouter } from '@angular/router';
import { AuthService } from '../../services/auth.service';
import { ApiService } from '../../services/api.service';

describe('SubscriptionHistoryPage', () => {
  let component: SubscriptionHistoryPage;
  let fixture: ComponentFixture<SubscriptionHistoryPage>;

  beforeEach(() => {
    TestBed.configureTestingModule({ providers: [
      provideRouter([]),
      { provide: AuthService, useValue: {
        coachServiceAllowed: () => false, revalidateSession: jasmine.createSpy().and.resolveTo(),
      } },
      { provide: ApiService, useValue: { get: async () => ({ can_access_service: true }) } },
    ] });
    fixture = TestBed.createComponent(SubscriptionHistoryPage);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('refreshes the athlete session when membership access returns', async () => {
    await component.loadMemberships();
    expect(TestBed.inject(AuthService).revalidateSession).toHaveBeenCalled();
  });
});
