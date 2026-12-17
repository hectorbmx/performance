import { NgZone, SimpleChange } from '@angular/core';
import { ToastController } from '@ionic/angular/standalone';
import { ApiService } from 'src/app/services/api.service';
import { AuthService } from 'src/app/services/auth.service';
import { authStorageKey } from 'src/app/services/auth-storage';
import { CoachLibraryService } from 'src/app/services/coach-library.service';
import { CoachTrainingPayload, CoachTrainingsService } from 'src/app/services/coach-trainings.service';
import { TrainingFormModalComponent } from './training-form-modal.component';

describe('Saving coach training from Ionic', () => {
  const key = authStorageKey('coach_training_draft:v1:7:edit:10');
  let postForm: jasmine.Spy;
  let editor: TrainingFormModalComponent;

  async function openEditor(): Promise<TrainingFormModalComponent> {
    const training: CoachTrainingPayload = {
      id: 10, title: 'Fuerza', scheduled_at: '2026-11-25', level: 'advanced', visibility: 'free',
      sections: [{ id: 21, name: 'Bloque principal', lifting_blocks: [{
        id: 31, exercise_name: 'Back Squat', rows: [{ id: 41, percentage: 75.5, sets: 3, reps: 5, rest_seconds: 90 }],
      }] }],
    };
    const component = new TrainingFormModalComponent(
      new CoachTrainingsService({ postForm } as unknown as ApiService),
      {} as CoachLibraryService,
      { create: async () => ({ present: async () => undefined }) } as unknown as ToastController,
      {} as NgZone,
      { coach: () => ({ id: 7 }), actorType: () => 'coach' } as unknown as AuthService,
    );
    component.isOpen = true;
    component.editMode = true;
    component.initialTraining = training;
    component.meta = { goals: [], types: [], units: [], clients: [], groups: [], result_types: [] };
    await component.ngOnChanges({ isOpen: new SimpleChange(false, true, true) });
    return component;
  }

  beforeEach(async () => {
    localStorage.removeItem(key);
    postForm = jasmine.createSpy('postForm').and.resolveTo({ data: { id: 10 } });
    editor = await openEditor();
  });
  afterEach(() => localStorage.removeItem(key));

  it('appends five series and another exercise without changing previous entries', () => {
    const section = editor.form.sections[0];
    const first = section.lifting_blocks![0];
    for (let i = 0; i < 5; i++) editor.addLiftingRow(first);
    editor.addLiftingBlock(section);
    expect(section.lifting_blocks!.length).toBe(2);
    expect(first.rows!.length).toBe(6);
    expect(first.rows![0].percentage).toBe(75.5);
    expect(section.lifting_blocks![1].rows!.length).toBe(1);
  });

  it('reveals the new fields and the next add button after rendering', async () => {
    const list = document.createElement('div');
    const button = document.createElement('button');
    const row = document.createElement('div');
    const actions = document.createElement('div');
    actions.className = 'lifting-actions';
    actions.append(button);
    document.body.append(list);
    try {
      list.append(actions);
      button.onclick = event => editor.revealLiftingItem(event);
      spyOn(actions, 'scrollIntoView');
      spyOn(row, 'scrollIntoView');
      button.click();
      list.insertBefore(row, actions);
      await new Promise(requestAnimationFrame);
      expect(actions.scrollIntoView).toHaveBeenCalled();
      expect(row.scrollIntoView).toHaveBeenCalled();
    } finally {
      list.remove();
    }
  });

  it('reveals the new exercise even after the old add button disappears', async () => {
    const builder = document.createElement('div');
    builder.className = 'lifting-builder';
    builder.innerHTML = '<article class="lifting-block"><button></button></article>';
    const button = builder.querySelector('button')!;
    const block = document.createElement('article');
    block.className = 'lifting-block';
    document.body.append(builder);
    try {
      button.onclick = event => editor.revealLiftingItem(event, true);
      spyOn(block, 'scrollIntoView');
      button.click();
      button.remove();
      builder.append(block);
      await new Promise(requestAnimationFrame);
      expect(block.scrollIntoView).toHaveBeenCalled();
    } finally {
      builder.remove();
    }
  });

  it('edits a regular section and adds one without rescheduling any athletes', async () => {
    const data = { ...editor.initialTraining, visibility: 'assigned', assigned_clients: [{id: 5}, {id: 6}],
      assigned_groups: [{id: 3}], sections: [{id: 22, name: 'WARM UP', lifting_blocks: []}] };
    const service = new CoachTrainingsService({get: async () => ({data})} as unknown as ApiService);
    editor.initialTraining = await service.show(10);
    editor.contentOnly = true;
    editor.sectionAction = 'add';
    await editor.ngOnChanges({isOpen: new SimpleChange(false, true, false)});
    expect(editor.form.sections.length).toBe(2);
    expect(editor.isLiftingEnabled(editor.form.sections[0])).toBeFalse();
    editor.form.sections[0].name = 'Movilidad';
    editor.form.sections[1].name = 'Fuerza';
    await editor.createTraining();
    const [url, body] = postForm.calls.mostRecent().args;
    expect(url).toBe('coach/trainings/10');
    expect(body.get('_method')).toBe('PATCH');
    expect(body.get('sections[0][id]')).toBe('22');
    expect(body.get('sections[1][name]')).toBe('Fuerza');
    for (const key of ['assigned_client_ids[]', 'assigned_group_ids[]', 'visibility', 'scheduled_at']) {
      expect(body.has(key)).toBeFalse();
    }
  });

  it('removes only the selected section from the edit copy', async () => {
    editor.initialTraining!.sections.push({id: 22, name: 'Movilidad'});
    editor.contentOnly = true;
    editor.sectionAction = 'remove';
    editor.sectionId = 21;
    await editor.ngOnChanges({isOpen: new SimpleChange(false, true, false)});
    expect(editor.initialTraining!.sections.length).toBe(2);
    expect(editor.form.sections.map(section => section.id)).toEqual([22]);
    expect(postForm).not.toHaveBeenCalled();
    await editor.createTraining();
    const body = postForm.calls.mostRecent().args[1];
    expect(body.get('sections[0][id]')).toBe('22');
    expect(body.has('sections[1][id]')).toBeFalse();
  });

  it('blocks an invalid percentage or fractional reps before sending the multipart request', async () => {
    const row = editor.form.sections[0].lifting_blocks![0].rows![0];
    row.percentage = 101;
    await editor.createTraining();
    expect(editor.saveError).toContain('fila 1');
    expect(editor.saveError).toContain('entre 0 y 100');

    row.percentage = 75.5;
    row.reps = 1.5;
    await editor.createTraining();
    expect(editor.saveError).toContain('números enteros');
    expect(postForm).not.toHaveBeenCalled();
  });

  it('restores a draft after a failed save and removes it after Laravel confirms success', async () => {
    editor.form.title = 'Fuerza modificada';
    postForm.and.rejectWith({ raw: { error: { errors: {
      'sections.0.lifting_blocks.0.rows.0.percentage': ['Porcentaje invalidado por Laravel.'],
    } } } });
    await editor.createTraining();
    expect(editor.saveError).toContain('Sección 1, ejercicio 1, fila 1');
    expect(localStorage.getItem(key)).toContain('Fuerza modificada');

    editor = await openEditor();
    expect(editor.form.title).toBe('Fuerza modificada');
    postForm.and.resolveTo({ data: { id: 10 } });
    await editor.createTraining();

    const [url, form] = postForm.calls.mostRecent().args as [string, FormData];
    expect(url).toBe('coach/trainings/10');
    expect(form.get('_method')).toBe('PATCH');
    expect(form.get('sections[0][lifting_blocks][0][rows][0][percentage]')).toBe('75.5');
    expect(form.get('sections[0][lifting_blocks][0][rows][0][id]')).toBe('41');
    expect(localStorage.getItem(key)).toBeNull();
  });
});
