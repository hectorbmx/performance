import { dictateOnIos } from './ios-dictation';
import { CommonModule } from '@angular/common';
import { Component, EventEmitter, Input, NgZone, Output, SimpleChanges } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Capacitor } from '@capacitor/core';
import { SpeechRecognition } from '@capgo/capacitor-speech-recognition';
import {
  IonButton,
  IonButtons,
  IonContent,
  IonFooter,
  IonHeader,
  IonIcon,
  IonInput,
  IonItem,
  IonLabel,
  IonModal,
  IonSelect,
  IonSelectOption,
  IonSpinner,
  IonTextarea,
  IonTitle,
  IonToolbar,
  ToastController,
} from '@ionic/angular/standalone';
import { addIcons } from 'ionicons';
import {
  addCircleOutline,
  barbellOutline,
  cameraOutline,
  closeOutline,
  micOutline,
  peopleOutline,
  saveOutline,
  stopCircleOutline,
  trashOutline,
  videocamOutline,
} from 'ionicons/icons';
import {
  CoachTrainingDTO,
  CoachTrainingLiftingBlockPayload,
  CoachTrainingLiftingRowPayload,
  CoachTrainingMetaDTO,
  CoachTrainingPayload,
  CoachTrainingSectionPayload,
  CoachTrainingsService,
} from 'src/app/services/coach-trainings.service';
import { CoachLibraryService, CoachLibraryVideoDTO } from 'src/app/services/coach-library.service';
import { WORKOUT_COVERS, WorkoutCover } from 'src/app/workout-covers';
import { AuthService } from 'src/app/services/auth.service';
import { authStorageKey } from 'src/app/services/auth-storage';
import type { ApiError } from 'src/app/services/api.service';

interface BrowserSpeechRecognition extends EventTarget {
  lang: string;
  start(): void;
  stop(): void;
  abort(): void;
}

type DictationTarget = 'notes' | CoachTrainingSectionPayload;

interface TrainingDraft {
  form: CoachTrainingPayload;
  cover: string | null;
  needsFiles: boolean;
}

interface DictationSession {
  target: DictationTarget;
  stop?: () => void | Promise<void>;
  cancel?: () => void | Promise<void>;
}

@Component({
  selector: 'app-training-form-modal',
  standalone: true,
  templateUrl: './training-form-modal.component.html',
  styleUrls: ['./training-form-modal.component.scss', './assignment.scss', './lifting.scss'],
  imports: [
    CommonModule,
    FormsModule,
    IonButton,
    IonButtons,
    IonContent,
    IonFooter,
    IonHeader,
    IonIcon,
    IonInput,
    IonItem,
    IonLabel,
    IonModal,
    IonSelect,
    IonSelectOption,
    IonSpinner,
    IonTextarea,
    IonTitle,
    IonToolbar,
  ],
})
export class TrainingFormModalComponent {
  @Input() isOpen = false;
  @Input() contentOnly = false;
  @Input() sectionAction: 'add' | 'edit' | 'remove' | null = null;
  @Input() sectionId?: number;
  private scrollIndex = -1;
  @Input() editMode = false;
  @Input() initialTraining: CoachTrainingPayload | null = null;
  @Input() presetClientId: number | null = null;
  @Input() lockClientAssignment = false;
  @Output() closed = new EventEmitter<void>();
  @Output() created = new EventEmitter<CoachTrainingDTO>();
  dictation: DictationSession | null = null;

  meta: CoachTrainingMetaDTO | null = null;
  videoPicker: { section: CoachTrainingSectionPayload; url: string; file: File | null; error: string | null } | null = null;
  libraryPicker: { section: CoachTrainingSectionPayload; selected: Set<number> } | null = null;
  libraryVideos: CoachLibraryVideoDTO[] = [];
  librarySearch = '';
  libraryLoading = false;
  libraryError = false;
  libraryHasMore = false;
  private libraryPage = 1;
  private libraryRequest = 0;
  assignmentPickerOpen = false;
  assignmentSearch = '';
  saving = false;
  saveError = '';
  draftStatus = '';
  hasDraft = false;
  private draftKey: string | null = null;
  private draftSnapshot = '';
  private needsDraftFiles = false;
  readonly canDismiss = async () => !this.saving;
  readonly workoutCovers = WORKOUT_COVERS;
  selectedCover: WorkoutCover | null = null;
  form: CoachTrainingPayload = this.emptyForm();

  get modalTitle(): string {
    return this.editMode ? 'Editar entrenamiento' : 'Nuevo entrenamiento';
  }

  constructor(
    private trainingsApi: CoachTrainingsService,
    private libraryApi: CoachLibraryService,
    private toastCtrl: ToastController,
    private zone: NgZone,
    private auth: AuthService,
  ) {
    addIcons({
      addCircleOutline,
      barbellOutline,
      cameraOutline,
      closeOutline,
      micOutline,
      peopleOutline,
      saveOutline,
      stopCircleOutline,
      trashOutline,
      videocamOutline,
    });
  }

  async ngOnChanges(changes: SimpleChanges) {
    if (changes['isOpen']) this.cancelDictation();
    if (changes['isOpen']?.currentValue) {
      this.form = this.initialTraining ? this.copyTraining(this.initialTraining) : this.emptyForm();
      this.selectedCover = null;
      this.applyAssignmentPreset();
      this.saveError = '';
      this.restoreDraft();
      this.scrollIndex = -1;
      if (this.contentOnly && this.sectionAction) {
        if (this.sectionAction === 'add') {
          this.addSection();
          this.scrollIndex = this.form.sections.length - 1;
        } else {
          const index = this.form.sections.findIndex(section => section.id === this.sectionId);
          if (index < 0) this.saveError = 'La sección ya no está en el borrador. Revisa los cambios antes de guardar.';
          else if (this.sectionAction === 'remove') {
            if (this.form.sections.length > 1) this.removeSection(index);
            else this.saveError = 'Debe quedar al menos una sección.';
            this.scrollIndex = Math.min(index, this.form.sections.length - 1);
          } else this.scrollIndex = index;
        }
      }
      if (!this.meta) {
        await this.loadMeta();
      }
    }
  }

  showSelectedSection(event: Event) {
    if (this.scrollIndex < 0) return;
    const modal = event.target as HTMLElement;
    modal.querySelectorAll('.section-card')[this.scrollIndex]?.scrollIntoView({block: 'start'});
  }

  close() {
    if (this.saving) return;
    this.saveDraft();
    this.cancelDictation();
    this.videoPicker = null;
    this.closeLibraryPicker();
    this.closed.emit();
  }

  ngOnDestroy(): void {
    this.saveDraft();
    this.cancelDictation();
  }

  ngDoCheck(): void {
    if (this.isOpen) this.saveDraft();
  }

  private restoreDraft(): void {
    const coachId = this.auth.coach()?.id ?? this.auth.user()?.id;
    const scope = this.editMode ? `${this.contentOnly ? 'content' : 'edit'}:${this.initialTraining?.id}` : `create:${this.presetClientId ?? 0}`;
    this.draftKey = this.auth.actorType() === 'coach' && coachId ? authStorageKey(`coach_training_draft:v1:${coachId}:${scope}`) : null;
    this.draftStatus = '';
    this.hasDraft = false;
    this.needsDraftFiles = false;
    try {
      const raw = this.draftKey ? localStorage.getItem(this.draftKey) : null;
      const draft: TrainingDraft | null = raw ? JSON.parse(raw) : null;
      if (draft && Array.isArray(draft.form?.sections)) {
        this.hasDraft = true;
        this.form = this.copyTraining(draft.form);
        this.applyAssignmentPreset();
        this.selectedCover = this.workoutCovers.find(cover => cover.src === draft.cover) ?? null;
        this.needsDraftFiles = draft.needsFiles;
        this.draftStatus = this.needsDraftFiles
          ? 'Borrador recuperado. Vuelve a seleccionar la portada o los videos que subiste.'
          : 'Borrador recuperado en este dispositivo.';
      }
    } catch {
      this.draftStatus = 'No se pudo recuperar el borrador de este dispositivo.';
    }
    this.draftSnapshot = this.serializeDraft();
  }

  private serializeDraft(): string {
    const draft: TrainingDraft = {
      form: this.form,
      cover: this.selectedCover?.src ?? null,
      needsFiles: this.needsDraftFiles || !!this.form.cover_image || this.form.sections.some(section => !!section.video_file),
    };
    return JSON.stringify(draft, (key, value) => key === 'cover_image' || key === 'video_file' ? undefined : value);
  }

  private saveDraft(): void {
    if (!this.draftKey) return;
    const snapshot = this.serializeDraft();
    if (snapshot === this.draftSnapshot) return;

    try {
      localStorage.setItem(this.draftKey, snapshot);
      this.hasDraft = true;
      this.draftSnapshot = snapshot;
      this.draftStatus = this.needsDraftFiles
        ? 'Borrador guardado. Los archivos locales se deben volver a seleccionar.'
        : 'Borrador guardado en este dispositivo.';
    } catch {
      this.draftStatus = 'No se pudo guardar el borrador en este dispositivo.';
    }
  }

  discardDraft(coverInput: HTMLInputElement): void {
    if (this.saving || !this.draftKey || !window.confirm('¿Descartar este borrador?')) return;
    try {
      if (localStorage.getItem(this.draftKey) === this.draftSnapshot) localStorage.removeItem(this.draftKey);
      this.form = this.initialTraining ? this.copyTraining(this.initialTraining) : this.emptyForm();
      this.applyAssignmentPreset();
      this.selectedCover = null;
      coverInput.value = '';
      this.needsDraftFiles = false;
      this.hasDraft = false;
      this.draftStatus = '';
      this.saveError = '';
      this.draftSnapshot = this.serializeDraft();
    } catch {
      this.draftStatus = 'No se pudo descartar el borrador de este dispositivo.';
    }
  }

  private clearSavedDraft(key: string | null, snapshot: string): void {
    if (!key) return;
    try {
      if (localStorage.getItem(key) === snapshot) localStorage.removeItem(key);
    } catch {
      // Local storage does not change the result of the API request.
    }
    this.draftKey = null;
  }

  openAssignmentPicker(): void {
    this.assignmentSearch = '';
    this.assignmentPickerOpen = true;
  }

  closeAssignmentPicker(): void {
    this.assignmentPickerOpen = false;
  }

  filteredAssignmentClients(): CoachTrainingMetaDTO['clients'] {
    const clients = this.meta?.clients ?? [];
    const query = this.assignmentSearch.trim().toLowerCase();
    if (!query) return clients;

    return clients.filter((client) =>
      `${client.label} ${client.email ?? ''}`.toLowerCase().includes(query),
    );
  }

  isClientAssigned(clientId: number): boolean {
    return this.form.assigned_client_ids?.includes(clientId) ?? false;
  }

  toggleClientAssignment(clientId: number, selected: boolean): void {
    if (clientId === this.presetClientId) return;

    const current = this.form.assigned_client_ids ?? [];
    this.form.assigned_client_ids = selected
      ? Array.from(new Set([...current, clientId]))
      : current.filter((id) => id !== clientId);
  }

  selectedAssignmentClients(): CoachTrainingMetaDTO['clients'] {
    const selectedIds = new Set(this.form.assigned_client_ids ?? []);
    return (this.meta?.clients ?? []).filter((client) => selectedIds.has(client.id));
  }

  selectedAssignmentGroups(): CoachTrainingMetaDTO['groups'] {
    const selectedIds = new Set(this.form.assigned_group_ids ?? []);
    return (this.meta?.groups ?? []).filter((group) => selectedIds.has(group.id));
  }

  removeClientAssignment(clientId: number): void {
    if (clientId === this.presetClientId) return;
    this.form.assigned_client_ids = (this.form.assigned_client_ids ?? []).filter((id) => id !== clientId);
  }

  removeGroupAssignment(groupId: number): void {
    this.form.assigned_group_ids = (this.form.assigned_group_ids ?? []).filter((id) => id !== groupId);
  }

  addSection() {
    this.form.sections = [...this.form.sections, this.emptySection()];
  }

  removeSection(index: number) {
    if (this.form.sections.length <= 1) return;
    if (this.dictation?.target === this.form.sections[index]) this.cancelDictation();
    this.form.sections = this.form.sections.filter((_, i) => i !== index);
  }

  openVideoPicker(section: CoachTrainingSectionPayload): void {
    this.videoPicker = { section, url: section.video_url ?? '', file: section.video_file ?? null, error: null };
  }

  setSectionVideoFile(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (!file || !this.videoPicker) return;

    this.videoPicker.error = this.sectionVideoError(file);
    if (!this.videoPicker.error) this.videoPicker.file = file;
  }

  applyVideoPicker(): void {
    if (!this.videoPicker || this.videoPicker.error) return;
    const { section, url, file } = this.videoPicker;
    section.video_url = url;
    section.video_file = file;
    this.videoPicker = null;
  }

  openLibraryPicker(section: CoachTrainingSectionPayload): void {
    this.libraryPicker = { section, selected: new Set(section.library_video_ids ?? []) };
    void this.searchLibrary('');
  }

  closeLibraryPicker(): void {
    this.libraryPicker = null;
    this.libraryRequest++;
  }

  searchLibrary(query: string): Promise<void> {
    this.librarySearch = query;
    this.libraryVideos = [];
    this.libraryHasMore = false;
    this.libraryPage = 0;
    return this.loadLibraryPage();
  }

  async loadLibraryPage(): Promise<void> {
    if (!this.libraryPicker) return;
    const request = ++this.libraryRequest;
    const page = this.libraryPage + 1;
    this.libraryLoading = true;
    this.libraryError = false;
    try {
      const result = await this.libraryApi.page({ q: this.librarySearch.trim(), page });
      if (request !== this.libraryRequest) return;
      this.libraryVideos = [...this.libraryVideos, ...result.items];
      this.libraryHasMore = result.hasMore;
      this.libraryPage = page;
    } catch {
      if (request === this.libraryRequest) this.libraryError = true;
    } finally {
      if (request === this.libraryRequest) this.libraryLoading = false;
    }
  }

  toggleLibraryVideo(id: number, checked: boolean): void {
    if (checked) this.libraryPicker?.selected.add(id);
    else this.libraryPicker?.selected.delete(id);
  }

  applyLibraryPicker(): void {
    if (!this.libraryPicker) return;
    this.libraryPicker.section.library_video_ids = [...this.libraryPicker.selected];
    this.closeLibraryPicker();
  }

  setCoverImage(event: Event): void {
    const input = event.target as HTMLInputElement;
    this.form.cover_image = input.files?.[0] ?? null;
    if (this.form.cover_image) this.selectedCover = null;
  }

  selectCover(cover: WorkoutCover | null, input: HTMLInputElement): void {
    this.selectedCover = cover;
    this.form.cover_image = null;
    input.value = '';
  }

  isLiftingEnabled(section: CoachTrainingSectionPayload): boolean {
    return Array.isArray(section.lifting_blocks);
  }

  setLiftingEnabled(section: CoachTrainingSectionPayload, enabled: boolean): void {
    section.lifting_blocks = enabled ? [this.emptyLiftingBlock()] : undefined;
  }

  addLiftingBlock(section: CoachTrainingSectionPayload): void {
    section.lifting_blocks = [...(section.lifting_blocks ?? []), this.emptyLiftingBlock()];
  }

  removeLiftingBlock(section: CoachTrainingSectionPayload, index: number): void {
    section.lifting_blocks = (section.lifting_blocks ?? []).filter((_, blockIndex) => blockIndex !== index);
  }

  addLiftingRow(block: CoachTrainingLiftingBlockPayload): void {
    block.rows = [...(block.rows ?? []), this.emptyLiftingRow()];
  }

  revealLiftingItem(event: Event, newExercise = false): void {
    const button = event.currentTarget as HTMLElement;
    const anchor = newExercise ? button.closest('.lifting-builder') : button.closest('.lifting-actions');
    requestAnimationFrame(() => {
      if (!anchor?.isConnected) return;
      if (newExercise) {
        anchor.querySelector('.lifting-block:last-of-type')?.scrollIntoView({ block: 'start' });
      } else {
        anchor.scrollIntoView({ block: 'nearest' });
        anchor.previousElementSibling?.scrollIntoView({ block: 'nearest' });
      }
    });
  }

  removeLiftingRow(block: CoachTrainingLiftingBlockPayload, index: number): void {
    block.rows = (block.rows ?? []).filter((_, rowIndex) => rowIndex !== index);
  }

  unitOptions(section: CoachTrainingSectionPayload) {
    if (!this.meta || !section.result_type || section.result_type === 'none') return [];
    return this.meta.units.filter((unit) => unit.result_type === section.result_type);
  }

  resultTypeLabel(value: string): string {
    if (value === 'none') return 'Sin resultados';
    return value;
  }

  async toggleDictation(target: DictationTarget): Promise<void> {
    if (this.saving) return;
    if (this.dictation) {
      if (this.dictation.target === target) {
        const stop = this.dictation.stop;
        this.dictation.stop = undefined;
        try {
          await stop?.();
        } catch {
          this.cancelDictation();
          await this.toast('No se pudo finalizar el dictado.', 'warning');
        }
      }
      return;
    }

    const session: DictationSession = { target };
    this.dictation = session;
    try {
      const transcript = Capacitor.isNativePlatform()
        ? await this.recognizeNative(session)
        : await this.recognizeBrowser(session);
      if (this.dictation !== session) return;
      const text = transcript.trim();
      if (!text) {
        await this.toast('No se detectó voz. Intenta de nuevo.', 'warning');
        return;
      }
      if (target === 'notes') {
        this.form.notes = [this.form.notes?.trimEnd(), text].filter(Boolean).join(' ');
      } else {
        target.description = [target.description?.trimEnd(), text].filter(Boolean).join(' ');
      }
    } catch (error) {
      if (this.dictation === session) {
        const message = error instanceof Error ? error.message : 'No se pudo completar el dictado. Intenta de nuevo.';
        await this.toast(message, 'warning');
      }
    } finally {
      if (this.dictation === session) this.dictation = null;
    }
  }

  private async recognizeNative(session: DictationSession): Promise<string> {
    const { available } = await SpeechRecognition.available();
    if (this.dictation !== session) return '';
    if (!available) throw new Error('El reconocimiento de voz no está disponible en este dispositivo.');

    const permission = await SpeechRecognition.requestPermissions();
    if (this.dictation !== session) return '';
    if (permission.speechRecognition !== 'granted') {
      throw new Error('Permite el acceso al micrófono y al reconocimiento de voz en los ajustes de la app.');
    }

    if (Capacitor.getPlatform() === 'ios') {
      return dictateOnIos(SpeechRecognition, session, () => this.dictation === session);
    }

    session.stop = () => SpeechRecognition.stop();
    session.cancel = () => SpeechRecognition.forceStop();
    try {
      const { matches } = await SpeechRecognition.start({ language: 'es-MX', maxResults: 1 });
      return matches?.[0] ?? '';
    } catch {
      throw new Error('No se pudo reconocer la voz. Intenta de nuevo.');
    }
  }

  private recognizeBrowser(session: DictationSession): Promise<string> {
    const browser = window as Window & {
      SpeechRecognition?: new () => BrowserSpeechRecognition;
      webkitSpeechRecognition?: new () => BrowserSpeechRecognition;
    };
    const Recognition = browser.SpeechRecognition ?? browser.webkitSpeechRecognition;
    if (!Recognition) {
      return Promise.reject(new Error('Este navegador no admite el dictado desde la app.'));
    }

    return new Promise((resolve, reject) => {
      const recognition = new Recognition();
      recognition.lang = 'es-MX';
      let transcript = '';
      recognition.addEventListener('result', (event) => {
        const { results } = event as Event & { results: SpeechRecognitionResultList };
        transcript = Array.from(results, (result) => result[0].transcript).join(' ');
      });
      recognition.addEventListener('end', () => this.zone.run(() => resolve(transcript)));
      recognition.addEventListener('error', (event) => {
        const { error } = event as Event & { error: string };
        this.zone.run(() => {
          if (error === 'no-speech') {
            resolve('');
            return;
          }
          reject(new Error(error === 'not-allowed' || error === 'service-not-allowed'
            ? 'Permite el acceso al micrófono para usar el dictado.'
            : 'No se pudo reconocer la voz. Intenta de nuevo.'));
        });
      });
      session.stop = () => recognition.stop();
      session.cancel = () => recognition.abort();
      recognition.start();
    });
  }

  cancelDictation(): void {
    const session = this.dictation;
    this.dictation = null;
    void Promise.resolve().then(() => session?.cancel?.()).catch(() => undefined);
  }

  async createTraining() {
    if (this.dictation || this.saving) return;
    this.saveError = '';
    this.saveDraft();
    const error = this.validateForm();
    if (error) {
      this.saveError = error;
      await this.toast(error, 'warning');
      return;
    }

    const draftKey = this.draftKey;
    const draftSnapshot = this.draftSnapshot;
    this.saving = true;
    try {
      const payload = { ...this.form };
      if (!payload.cover_image && (this.selectedCover || !this.editMode)) {
        const cover = this.selectedCover ?? WORKOUT_COVERS[Math.floor(Math.random() * WORKOUT_COVERS.length)];
        const response = await fetch(cover.src);
        if (!response.ok) throw new Error('No se pudo cargar la portada del entrenamiento.');

        const blob = await response.blob();
        const filename = cover.src.slice(cover.src.lastIndexOf('/') + 1);
        payload.cover_image = new File([blob], filename, { type: 'image/jpeg' });
      }

      const training = this.editMode && this.form.id
        ? await this.trainingsApi.update(this.form.id, payload, this.contentOnly)
        : await this.trainingsApi.store(payload);
      this.clearSavedDraft(draftKey, draftSnapshot);
      this.saving = false;
      this.created.emit(training);
      await this.toast(this.editMode ? 'Entrenamiento actualizado.' : 'Entrenamiento creado.', 'success');
    } catch (err) {
      const apiError = err as ApiError;
      const errors = apiError?.raw?.error?.errors as Record<string, string[]> | undefined;
      const field = Object.keys(errors ?? {})[0];
      const match = /^sections[.](\d+)[.]lifting_blocks[.](\d+)[.]rows[.](\d+)[.]/.exec(field ?? '');
      const location = match ? `Sección ${Number(match[1]) + 1}, ejercicio ${Number(match[2]) + 1}, fila ${Number(match[3]) + 1}. ` : '';
      this.saveError = location + (errors?.[field]?.[0] ?? apiError?.message ?? 'No se pudo guardar el entrenamiento.');
      await this.toast(this.saveError, 'danger');
    } finally {
      this.saving = false;
    }
  }

  private async loadMeta() {
    try {
      this.meta = await this.trainingsApi.meta();
    } catch (err: any) {
      await this.toast(err?.message ?? 'No se pudieron cargar catalogos.', 'danger');
    }
  }

  shouldShowAssignmentSelectors(): boolean {
    return this.form.visibility === 'assigned' && !this.lockClientAssignment;
  }

  assignmentLabel(): string {
    if (!this.lockClientAssignment || !this.presetClientId) return 'Selecciona atletas o grupos para asignar.';

    const client = this.meta?.clients.find((item) => item.id === this.presetClientId);
    const additionalClients = Math.max((this.form.assigned_client_ids?.length ?? 1) - 1, 0);
    if (!client) return 'Se asignara al atleta seleccionado.';
    return additionalClients > 0
      ? `Se asignara a ${client.label} y ${additionalClients} atleta(s) mas.`
      : `Se asignara a ${client.label}.`;
  }

  private applyAssignmentPreset() {
    if (!this.presetClientId) return;

    this.form.visibility = 'assigned';
    this.form.assigned_client_ids = [this.presetClientId];
    this.form.assigned_group_ids = [];
  }

  private validateForm(): string | null {
    if (!this.form.title.trim()) return 'El titulo es requerido.';
    if (this.form.title.trim().length > 150) return 'El título admite hasta 150 caracteres.';
    if (!this.contentOnly && !this.form.scheduled_at) return 'La fecha es requerida.';
    if (this.hasValue(this.form.duration_minutes) && !this.isIntegerInRange(this.form.duration_minutes, 1, 600)) {
      return 'La duración debe ser un número entero entre 1 y 600 minutos.';
    }
    if (this.form.sections.length === 0) return 'Agrega al menos una sección.';
    if (!this.contentOnly && this.form.visibility === 'assigned') {
      const hasClients = (this.form.assigned_client_ids?.length ?? 0) > 0;
      const hasGroups = (this.form.assigned_group_ids?.length ?? 0) > 0;
      if (!hasClients && !hasGroups) return 'Asigna al menos un atleta o grupo.';
    }
    if (this.form.sections.some((section) => !section.name.trim())) {
      return 'Todas las secciones necesitan nombre.';
    }

    for (const [index, section] of this.form.sections.entries()) {
      if (section.name.trim().length > 100) return `El nombre de la sección ${index + 1} admite hasta 100 caracteres.`;
      if ((section.video_url?.trim().length ?? 0) > 255) return `La URL del video de la sección ${index + 1} admite hasta 255 caracteres.`;
      const error = section.video_file && this.sectionVideoError(section.video_file);
      if (error) return error;
    }

    if (this.form.cover_image) {
      const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
      if (!validTypes.includes(this.form.cover_image.type)) {
        return 'La portada debe ser JPG, PNG o WEBP.';
      }

      if (this.form.cover_image.size > 4 * 1024 * 1024) {
        return 'La portada debe pesar como maximo 4 MB.';
      }
    }

    for (const [sectionIndex, section] of this.form.sections.entries()) {
      if (!this.isLiftingEnabled(section)) continue;

      const blocks = section.lifting_blocks ?? [];
      if (blocks.length === 0) {
        return `Agrega al menos un ejercicio en la seccion ${sectionIndex + 1}.`;
      }

      for (const [blockIndex, block] of blocks.entries()) {
        if (!block.exercise_name.trim()) {
          return `El ejercicio ${blockIndex + 1} de la seccion ${sectionIndex + 1} necesita nombre.`;
        }
        if (block.exercise_name.trim().length > 160) {
          return `El nombre del ejercicio ${blockIndex + 1} de la sección ${sectionIndex + 1} admite hasta 160 caracteres.`;
        }

        const rows = block.rows ?? [];
        if (rows.length === 0) {
          return `Agrega al menos una serie para ${block.exercise_name}.`;
        }

        for (const [rowIndex, row] of rows.entries()) {
          const location = `Sección ${sectionIndex + 1}, ejercicio ${blockIndex + 1} (${block.exercise_name}), fila ${rowIndex + 1}.`;
          if (!this.isIntegerInRange(row.reps, 1, 1000) || !this.isIntegerInRange(row.sets, 1, 1000)) {
            return `${location} Las repeticiones y series deben ser números enteros entre 1 y 1000.`;
          }

          if (this.hasValue(row.percentage)
            && (!this.isNumber(row.percentage) || Number(row.percentage) < 0 || Number(row.percentage) > 100)) {
            return `${location} El porcentaje debe estar entre 0 y 100.`;
          }

          if (this.hasValue(row.rest_seconds) && !this.isIntegerInRange(row.rest_seconds, 0, 86400)) {
            return `${location} El descanso debe ser un número entero entre 0 y 86400 segundos.`;
          }
        }
      }
    }

    return null;
  }

  private sectionVideoError(file: File): string | null {
    const compatibleType = file.type === 'video/mp4' || file.type === 'video/quicktime'
      || (!file.type && /\.(mp4|mov)$/i.test(file.name));
    if (!compatibleType) return 'Selecciona un video MP4 o MOV.';
    if (file.size > 10 * 1024 * 1024) return 'El video debe pesar como máximo 10 MB.';
    return null;
  }

  private emptyForm(): CoachTrainingPayload {
    return {
      title: '',
      scheduled_at: this.today(),
      duration_minutes: 60,
      level: 'beginner',
      goal: 'mixed',
      type: 'fitness',
      training_goal_catalog_id: null,
      training_type_catalog_id: null,
      visibility: 'assigned',
      notes: '',
      tag_color: '#2563eb',
      assigned_client_ids: [],
      assigned_group_ids: [],
      sections: [this.emptySection()],
    };
  }

  private copyTraining(training: CoachTrainingPayload): CoachTrainingPayload {
    return {
      ...training,
      assigned_client_ids: [...(training.assigned_client_ids ?? [])],
      assigned_group_ids: [...(training.assigned_group_ids ?? [])],
      sections: training.sections.map((section) => ({
        ...section,
        library_video_ids: [...(section.library_video_ids ?? [])],
        lifting_blocks: section.lifting_blocks?.map((block) => ({
          ...block,
          rows: block.rows?.map((row) => ({ ...row })),
        })),
      })),
    };
  }

  private emptySection(): CoachTrainingSectionPayload {
    return {
      name: '',
      description: '',
      video_url: '',
      library_video_ids: [],
      result_type: 'none',
      unit_id: null,
    };
  }

  private emptyLiftingBlock(): CoachTrainingLiftingBlockPayload {
    return {
      exercise_catalog_id: null,
      exercise_name: '',
      notes: '',
      rows: [this.emptyLiftingRow()],
    };
  }

  private emptyLiftingRow(): CoachTrainingLiftingRowPayload {
    return {
      percentage: null,
      reps: 1,
      sets: 1,
      rest_seconds: null,
      notes: '',
    };
  }

  private isNumber(value: number | string): boolean {
    return value !== '' && Number.isFinite(Number(value));
  }

  private hasValue(value: number | string | null | undefined): value is number | string {
    return value !== null && value !== undefined && value !== '';
  }

  private isIntegerInRange(value: number | string | null | undefined, min: number, max: number): boolean {
    if (!this.hasValue(value)) return false;
    const number = Number(value);
    return Number.isInteger(number) && number >= min && number <= max;
  }

  private today(): string {
    return new Date().toISOString().slice(0, 10);
  }

  private async toast(message: string, color: 'success' | 'danger' | 'warning' | 'medium' = 'medium') {
    const toast = await this.toastCtrl.create({
      message,
      color,
      duration: 2200,
      position: 'top',
    });
    await toast.present();
  }
}
