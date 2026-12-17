import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { TrainingDetailsPage } from './training-details.page';
import { TrainingApiService } from '../../services/training-api.service';
import { AuthService } from '../../services/auth.service';
import { ProfileService } from '../../services/profile.service';

describe('TrainingDetailsPage lifting', () => {
  const row = (id: number, rest_seconds: number | null) => ({
    id, rest_seconds, percentage: 50 + id, reps: 5, sets: 1,
    set_statuses: [{ set_number: 1, status: null }]
  });
  let fixture: ComponentFixture<TrainingDetailsPage>;
  let page: TrainingDetailsPage;
  let rows: any[];
  let api: any;
  const mark = (i: number, status: 'completed' | 'failed' = 'completed') =>
    page.saveLiftingSetStatus(rows[i], rows[i].set_statuses[0], status);

  beforeEach(async () => {
    rows = [row(1, 90), row(2, null), row(3, 0), row(4, 180)];
    const data = {progress: {}, training_session: {id: 1}, sections: [{id: 1, lifting_blocks: [
      {id: 1, exercise_name: 'Press', rows: rows.slice(0, 2)},
      {id: 2, exercise_name: 'Squat', rows: rows.slice(2)}
    ]}]};
    api = {
      show: async () => ({ok: true, data}),
      saveLiftingSet: jasmine.createSpy().and.resolveTo({ok: true}),
      saveLiftingRest: jasmine.createSpy().and.resolveTo({ok: true, actual_rest_seconds: 83})
    };
    TestBed.configureTestingModule({imports: [TrainingDetailsPage], providers: [
      provideRouter([]), {provide: TrainingApiService, useValue: api},
      {provide: AuthService, useValue: {context: () => ({client_id: 8, coach_id: 3, user_app_id: 1})}},
      {provide: ProfileService, useValue: {}}
    ]});
    fixture = TestBed.createComponent(TrainingDetailsPage);
    page = fixture.componentInstance;
    page.assignmentId = 7;
    page.rest.clear();
    page.rest.enabled.set(true);
    page.rest.sound.set(false);
    spyOn<any>(page, 'showSuccessToast').and.resolveTo();
    await page.loadDetails();
  });

  afterEach(() => page.rest.clear());

  it('renders the minimized rest and lets the athlete reopen a finished block', async () => {
    spyOn(page, 'ngOnInit').and.resolveTo();
    await mark(0);
    page.rest.expanded.set(false);
    fixture.detectChanges();
    const root = fixture.nativeElement;
    expect(root.querySelector('.rest-dock')).toBeTruthy();
    expect(root.querySelector('.lift-next')).toBeTruthy();
    await mark(1);
    page.rest.expanded.set(false);
    fixture.detectChanges();
    expect(root.querySelector('.td-lift-block .td-lift-row')).toBeTruthy();
    const block = root.querySelector('.td-lift-block');
    expect(block.querySelector('.td-lift-row')).toBeNull();
    block.querySelector('.lift-toggle').click();
    fixture.detectChanges();
    expect(block.querySelectorAll('.td-lift-row').length).toBe(2);
  });

  it('uses the finished row across percentages and exercises, without restarting for corrections', async () => {
    await mark(0);
    expect(page.rest.active()?.seconds).toBe(90);
    expect(page.restNext?.row.percentage).toBe(52);
    await mark(0, 'failed');
    expect(api.saveLiftingRest).not.toHaveBeenCalled();
    await page.finishRest(false);
    expect(api.saveLiftingRest).toHaveBeenCalledWith(7, 1, 1, jasmine.any(Number));
    expect(rows[0].set_statuses[0].actual_rest_seconds).toBe(83);
    await mark(1, 'failed');
    expect(page.liftingInfo[1].folded).toBeTrue();
    expect(page.rest.active()?.seconds).toBe(120);
    expect(page.restNext?.exercise).toBe('Squat');
    await mark(2);
    expect(page.rest.active()).toBeNull();
    await mark(3);
    expect(page.rest.active()).toBeNull();
    await mark(0);
    expect(page.rest.active()).toBeNull();
  });

  it('starts only after success and allows retrying a failed rest save', async () => {
    api.saveLiftingSet.and.resolveTo({ok: false});
    await mark(0);
    expect(page.rest.active()).toBeNull();
    api.saveLiftingSet.and.resolveTo({ok: true});
    await mark(0);
    api.saveLiftingRest.and.rejectWith(new Error());
    expect(await page.finishRest(false)).toBeFalse();
    expect(page.restError).toBeTruthy();
    api.saveLiftingRest.and.resolveTo({ok: true, actual_rest_seconds: 45});
    expect(await page.finishRest(false)).toBeTrue();
    expect(page.rest.active()).toBeNull();
  });
});
