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
