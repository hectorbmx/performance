import { fakeAsync, TestBed, tick } from '@angular/core/testing';
import { clockText, restPlan, SeriesRestService } from './series-rest.service';
import { LocalExecution } from './workout-offline.store';

describe('Series rest', () => {
  function session(seconds: number | null): LocalExecution {
    const exercise = (uuid: string) => ({sets:[{uuid, prescribed:{rest_seconds:seconds}}]});
    return {records:{}, execution:{status:'in_progress',prescription:{content:{
      sections:[{exercises:[exercise('first')]},{exercises:[exercise('last')]}]
    }}}} as unknown as LocalExecution;
  }

  it('uses the prescription across exercises and defaults only when missing', () => {
    expect(restPlan(session(180), 'first')).toEqual({seconds:180,next:'last'});
    expect(restPlan(session(null), 'first')?.seconds).toBe(120);
    expect(restPlan(session(0), 'first')).toBeNull();
  });

  it('does not restart on edits or after the final pending set', () => {
    const local = session(90);
    local.records['first'] = {} as LocalExecution['records'][string];
    expect(restPlan(local,'first')).toBeNull();
    expect(restPlan(local,'last')).toBeNull();
  });

  it('counts only unpaused time, keeps the prescription and measures overtime', fakeAsync(() => {
    const service = TestBed.inject(SeriesRestService);
    service.start('owner','exec','first',{seconds:90,next:'last'});
    tick(5000);
    service.togglePause();
    tick(8000);
    expect(service.remaining()).toBe(85);
    service.adjust(15);
    expect(service.remaining()).toBe(100);
    expect(service.active()?.seconds).toBe(90);
    service.togglePause();
    tick(103000);
    expect(clockText(service.remaining())).toBe('+00:03');
    expect(service.elapsed()).toBe(108);
    expect(service.active()?.notified).toBeTrue();
    service.clear();
  }));

  it('recovers a running timer only for its owner and execution', fakeAsync(() => {
    const timer = TestBed.inject(SeriesRestService);
    timer.start('owner','exec','first',{seconds:120,next:'last'});
    tick(4000);
    const restored = TestBed.runInInjectionContext(() => new SeriesRestService());
    restored.restore('other','exec');
    restored.restore('owner','other');
    expect(restored.active()).toBeNull();
    restored.restore('owner','exec');
    expect(clockText(restored.remaining())).toBe('01:56');
    timer.clear();
    restored.clear();
  }));
});
