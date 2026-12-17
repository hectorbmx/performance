import { AuthService } from '../../services/auth.service';
import { AUTH_API_SCOPE } from '../../services/auth-storage';
import { assignedOwner } from '../../services/workout-offline.migration';
import { SeriesRestService, clockText } from '../../services/series-rest.service';
import { SeriesRestComponent } from '../../components/series-rest.component';
import { Component, inject, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ActivatedRoute, Router } from '@angular/router';
import { DomSanitizer, SafeResourceUrl } from '@angular/platform-browser';
import { FormsModule } from '@angular/forms';
import { Browser } from '@capacitor/browser';
import { Capacitor } from '@capacitor/core';


import {
  IonContent,
  IonHeader,
  IonTitle,
  IonToolbar,
  IonButtons,
  IonBackButton,
  IonButton,
  IonSpinner,
  IonIcon,
  ToastController,
} from '@ionic/angular/standalone';

import { addIcons } from 'ionicons';
import {
  arrowBack,
  timeOutline,
  barbellOutline,
  playCircle,
  flashOutline,
  checkmarkOutline,
  closeOutline,
  calculatorOutline,
  fitnessOutline, logoYoutube } from 'ionicons/icons';

import {
  TrainingApiService,
  TrainingDetailDTO,
  TrainingLiftingRowDTO,
  TrainingLiftingSetStatusDTO,
  TrainingSectionDTO,
} from '../../services/training-api.service';
import { ProfileService } from '../../services/profile.service';
import { useWorkoutCoverOnError, workoutCoverForSession } from '../../workout-covers';

type PercentageMetric = {
  id: number | null;
  code: string | null;
  name: string;
  unit: string | null;
  type: string | null;
  last: {
    value: number;
    recorded_at: string | null;
  } | null;
};

@Component({
  selector: 'app-training-details',
  templateUrl: './training-details.page.html',
  styleUrls: ['./training-details.page.scss', './training-controls.scss', './training-theme.scss', './lifting-progress.scss'],
  standalone: true,
  imports: [
    CommonModule, SeriesRestComponent,
    FormsModule,
    IonContent,
    IonHeader,
    IonTitle,
    IonToolbar,
    IonButtons,
    IonBackButton,
    IonButton,
    IonSpinner,
    IonIcon,
  ],
})
export class TrainingDetailsPage implements OnInit {
  assignmentId: number | null = null;
  sessionId: number | null = null;
  isFree = false;

  loading = true;
  errorMsg: string | null = null;

  expandedSectionId: number | null = null;

  editingSectionValue: string = '';
  editingSectionNotes: string = '';
  
  editingResultValue: string = '';
  editingResultNotes: string = '';


  savingResult = false;
  savingLiftingKey: string | null = null;
  data: any;
  savingSectionId: number | null = null;
  private activeSuccessToast: HTMLIonToastElement | null = null;

  // Este es el que usa el HTML (detailed)
  detail: TrainingDetailDTO | null = null;
  readonly workoutCoverForSession = workoutCoverForSession;
  readonly useWorkoutCoverOnError = useWorkoutCoverOnError;
  isPercentageCalculatorOpen = false;
  percentageMetrics: PercentageMetric[] = [];
  percentageMetricsLoading = false;
  percentageMetricsLoaded = false;
  percentageMetricsError: string | null = null;
  selectedPercentageMetricCode: string | null = null;
  percentageBaseValue: number | null = null;
  percentageRoundStep = 1;
  readonly percentageSteps = [100, 95, 90, 85, 80, 75, 70, 65, 60, 55, 50];
  readonly percentageRoundOptions = [
    { label: 'Exacto', value: 0 },
    { label: '0.5 kg', value: 0.5 },
    { label: '1 kg', value: 1 },
    { label: '2.5 kg', value: 2.5 },
  ];

  
  constructor(
    private route: ActivatedRoute,
    private router: Router,
    private trainingApi: TrainingApiService,
    private profileService: ProfileService,
    private sanitizer: DomSanitizer,
    private toastCtrl: ToastController,
    
  ) {
    addIcons({timeOutline,barbellOutline,flashOutline,fitnessOutline,logoYoutube,arrowBack,playCircle,checkmarkOutline,closeOutline,calculatorOutline,});
  }

async ngOnInit() {
  const assignmentParam = this.route.snapshot.paramMap.get('assignmentId');
  const sessionParam = this.route.snapshot.paramMap.get('sessionId');

  const assignmentId = assignmentParam ? Number(assignmentParam) : null;
  const sessionId = sessionParam ? Number(sessionParam) : null;

  // 1) Assigned
  if (assignmentId && !Number.isNaN(assignmentId)) {
    this.isFree = false;
    this.assignmentId = assignmentId;
    await this.loadDetails();
    return;
  }

// 2) Free
if (sessionId && !Number.isNaN(sessionId)) {
  this.isFree = true;
  this.sessionId = sessionId;

  await this.loadFreeDetails(); // ✅ crea assignment y luego carga details por assignment
  return;
}



  this.errorMsg = 'ID de entrenamiento inválido';
  this.loading = false;
}

openOfflineRecorder(): void {
  if (this.assignmentId) void this.router.navigate(['/workout-recorder'], { queryParams: { assignment: this.assignmentId } });
}

toggleSectionResult(section: TrainingSectionDTO) {
    // Solo expandimos si acepta resultados y no está completada
    if (!section.accepts_results ) return;

    if (this.expandedSectionId === section.id) {
      this.expandedSectionId = null;
      this.editingSectionValue = '';
      this.editingSectionNotes = '';
      return;
    }

      this.expandedSectionId = section.id;
  this.editingResultValue = section.result?.value ?? '';
  this.editingResultNotes = section.result?.notes ?? '';
  }

  cancelSectionResultEdit(ev: Event) {
    ev.stopPropagation();
    this.expandedSectionId = null;
    this.editingSectionValue = '';
    this.editingSectionNotes = '';
  }

  async loadDetails() {
    if (!this.assignmentId) return;

    this.loading = true;
    this.errorMsg = null;
    this.detail = null;

    try {
      const res = await this.trainingApi.show(this.assignmentId);

      if (!res?.ok || !res.data) {
        this.errorMsg = 'No se pudo cargar el entrenamiento';
        return;
      }

      this.detail = res.data;
      this.indexLifting();
    } catch (e: any) {
      this.errorMsg = e?.message ?? 'Error cargando entrenamiento';
    } finally {
      this.loading = false;
    }
  }

async loadFreeDetails() {
  if (!this.sessionId) return;

  this.loading = true;
  this.errorMsg = null;
  this.detail = null;

  try {
    const started = await this.trainingApi.startFreeSession(this.sessionId);

    if (!started?.ok || !started.data?.assignment_id) {
      this.errorMsg = 'No se pudo iniciar el entrenamiento libre';
      return;
    }

    // ✅ clave: ya tienes assignment real
    this.assignmentId = started.data.assignment_id;

    // ✅ ahora reuse del flujo normal
    await this.loadDetails();
  } catch (e: any) {
    this.errorMsg = e?.message ?? 'Error iniciando entrenamiento libre';
  } finally {
    this.loading = false;
  }
}


  // =========================
  // Helpers para el HTML
  // =========================
  trackBySectionId(_: number, s: TrainingSectionDTO) {
    return s.id;
  }

  trackByLiftingRowId(_: number, row: TrainingLiftingRowDTO) {
    return row.id;
  }

  trackBySetNumber(_: number, set: TrainingLiftingSetStatusDTO) {
    return set.set_number;
  }

  hasLifting(section: TrainingSectionDTO): boolean {
    return (section.lifting_blocks ?? []).some((block) => (block.rows ?? []).length > 0);
  }

  liftingPrescription(row: TrainingLiftingRowDTO): string {
    const intensity = row.percentage === null ? 'Sin %' : `${row.percentage}%`;
    return `${intensity} · ${row.sets} x ${row.reps}`;
  }

  restLabel(seconds: number | null): string {
    return seconds === 0 ? 'Sin descanso' : 'Descanso ' + clockText(seconds ?? 120) + (seconds == null ? ' sugerido' : '');
  }

  liftingSetKey(rowId: number, setNumber: number): string {
    return `${rowId}:${setNumber}`;
  }

  isSectionSaving(sectionId: number): boolean {
    return this.savingSectionId === sectionId;
  }

  async openPercentageCalculator() {
    this.isPercentageCalculatorOpen = true;

    if (!this.percentageMetricsLoaded && !this.percentageMetricsLoading) {
      await this.loadPercentageMetrics();
    }
  }

  closePercentageCalculator() {
    this.isPercentageCalculatorOpen = false;
  }

  get selectedPercentageMetric(): PercentageMetric | null {
    return this.percentageMetrics.find((metric) => metric.code === this.selectedPercentageMetricCode) ?? null;
  }

  get percentageRows() {
    const base = Number(this.percentageBaseValue);

    return this.percentageSteps.map((percentage) => ({
      percentage,
      weight: Number.isFinite(base) && base > 0 ? this.roundPercentageWeight(base * (percentage / 100)) : null,
    }));
  }

  get percentageBaseSourceLabel(): string {
    const metric = this.selectedPercentageMetric;

    if (!metric?.last) return 'Sin registro en perfil; usa este campo como base temporal.';

    const base = Number(this.percentageBaseValue);
    const profileValue = Number(metric.last.value);

    return Number.isFinite(base) && Math.abs(base - profileValue) < 0.001
      ? 'Tomado de tu perfil.'
      : 'Ajuste temporal para esta consulta.';
  }

  selectPercentageMetric(metric: PercentageMetric) {
    this.selectedPercentageMetricCode = metric.code;
    this.percentageBaseValue = metric.last?.value ?? null;
  }

  selectPercentageMetricByCode(code: string | null): void {
    const metric = this.percentageMetrics.find((item) => item.code === code);
    if (metric) {
      this.selectPercentageMetric(metric);
    }
  }

  private inferPercentageMetricCodeFromTraining(): string | null {
    const exerciseNames: string[] = [];

    for (const section of this.detail?.sections ?? []) {
      for (const block of section.lifting_blocks ?? []) {
        exerciseNames.push(this.normalizeExerciseName(block.exercise_name));
      }
    }

    for (const name of exerciseNames) {
      if (name.includes('back squat') || name.includes('backsquat')) return 'back_squat_1rm';
      if (name.includes('snatch')) return 'snatch_1rm';
      if (name.includes('clean')) return 'clean_1rm';
    }

    return null;
  }

  private normalizeExerciseName(value: string | null | undefined): string {
    return (value ?? '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[_-]+/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  private roundPercentageWeight(value: number): number {
    const step = Number(this.percentageRoundStep);

    if (!Number.isFinite(step) || step <= 0) {
      return Math.round(value * 100) / 100;
    }

    return Math.round((Math.round(value / step) * step) * 100) / 100;
  }

  private async loadPercentageMetrics() {
    this.percentageMetricsLoading = true;
    this.percentageMetricsError = null;

    try {
      const res = await this.profileService.getMyProfile();
      const metrics = Array.isArray(res?.metrics) ? res.metrics : [];

      this.percentageMetrics = metrics.map((metric: any) => ({
        id: metric.id ?? null,
        code: metric.code ?? null,
        name: metric.name ?? 'Metrica',
        unit: metric.unit ?? null,
        type: metric.type ?? null,
        last: metric.last
          ? {
              value: Number(metric.last.value),
              recorded_at: metric.last.recorded_at ?? null,
            }
          : null,
      }));
      const inferredCode = this.inferPercentageMetricCodeFromTraining();
      const inferredMetric = inferredCode
        ? this.percentageMetrics.find((metric) => metric.code === inferredCode) ?? null
        : null;
      const defaultMetric = inferredMetric ?? this.percentageMetrics.find((metric) => metric.last) ?? this.percentageMetrics[0] ?? null;

      if (defaultMetric && !this.selectedPercentageMetricCode) {
        this.selectPercentageMetric(defaultMetric);
      }

      this.percentageMetricsLoaded = true;
    } catch (e: any) {
      this.percentageMetricsError = e?.message ?? 'No se pudieron cargar tus metricas.';
    } finally {
      this.percentageMetricsLoading = false;
    }
  }

  private applyProgress(progress: any) {
    if (!this.detail || !progress) return;

    const sectionsCompleted =
      progress.sections_completed ?? progress.sections_with_results ?? this.detail.progress.sections_completed;

    this.detail.progress = {
      sections_total: progress.sections_total ?? this.detail.progress.sections_total,
      sections_completed: sectionsCompleted,
      pct: progress.pct ?? this.detail.progress.pct,
    };
  }

  private applyAssignmentStatus(status: any) {
    if (!this.detail || !status) return;
    this.detail.status = status;
  }

  private refreshProgressFromSections() {
    if (!this.detail) return;

    const sectionsCompleted = this.detail.sections.filter((section) => section.completed || section.is_completed).length;
    const sectionsTotal = this.detail.progress.sections_total || this.detail.sections.length;

    this.detail.progress = {
      sections_total: sectionsTotal,
      sections_completed: sectionsCompleted,
      pct: sectionsTotal > 0 ? Math.round((sectionsCompleted / sectionsTotal) * 100) : 0,
    };
  }

  private syncSectionCompletion(section: TrainingSectionDTO, completed: boolean) {
    section.completed = completed;
    section.is_completed = completed;
    this.refreshProgressFromSections();
  }

  private async showSuccessToast(message: string) {
    if (this.activeSuccessToast) {
      await this.activeSuccessToast.dismiss().catch(() => undefined);
      this.activeSuccessToast = null;
    }

    const toast = await this.toastCtrl.create({
      message,
      duration: 1400,
      position: 'bottom',
      color: 'success',
      cssClass: 'td-success-toast',
    });

    this.activeSuccessToast = toast;
    await toast.present();

    toast.onDidDismiss().then(() => {
      if (this.activeSuccessToast === toast) {
        this.activeSuccessToast = null;
      }
    });
  }

  readonly rest = inject(SeriesRestService);
  private readonly auth = inject(AuthService);
  readonly clock = clockText;
  private visible = true;
  private get execution() { return 'lifting:' + this.assignmentId; }
  private get owner() {
    const c = this.auth.context();
    return c?.client_id && c.coach_id
      ? assignedOwner(AUTH_API_SCOPE, c.user_app_id, [c.client_id, c.coach_id]) : null;
  }

  liftingInfo: Record<number, { number: number; done: number; total: number; folded: boolean }> = {};
  private steps: Array<{key: string; blockId: number; exercise: string; number: number;
    row: TrainingLiftingRowDTO; set: TrainingLiftingSetStatusDTO}> = [];
  nextKey = '';
  endingRest = false;
  restError = '';
  private pendingSeconds: number | null = null;

  ionViewWillEnter() {
    this.visible = true;
    if (this.detail) this.restoreRest();
  }

  ionViewWillLeave() {
    this.visible = false;
    if (this.rest.visibleLifting() === this.execution) this.rest.visibleLifting.set(null);
  }

  ngOnDestroy() { this.ionViewWillLeave(); }

  private indexLifting() {
    this.steps = [];
    this.liftingInfo = {};
    let number = 0;
    for (const section of this.detail?.sections ?? []) {
      for (const block of section.lifting_blocks ?? []) {
        const info = this.liftingInfo[block.id] = {number: ++number, done: 0, total: 0, folded: false};
        for (const row of block.rows) {
          for (const set of row.set_statuses) {
            if (set.status) info.done++;
            this.steps.push({key: this.liftingSetKey(row.id, set.set_number), blockId: block.id,
              exercise: block.exercise_name, number: ++info.total, row, set});
          }
        }
        this.liftingInfo[block.id].folded = !!info.total && info.total === info.done;
      }
    }
    this.nextKey = this.steps.find(x => !x.set.status)?.key ?? '';
    if (this.visible) this.restoreRest();
  }

  private restoreRest() {
    const owner = this.owner;
    if (!owner || !this.assignmentId) return;
    this.rest.visibleLifting.set(this.execution);
    this.rest.restore(owner, this.execution);
    const timer = this.timer;
    if (!timer) return;
    const prior = this.steps.find(x => x.key === timer.set);
    if (!prior?.set.status || prior.set.actual_rest_seconds != null ||
        !this.steps.some(x => x.key === timer.next && !x.set.status)) {
      this.discardRest();
    } else this.nextKey = timer.next;
  }

  private get timer() {
    const timer = this.rest.active();
    return timer?.execution === this.execution && timer.owner === this.owner ? timer : null;
  }

  get restNext() {
    const timer = this.timer;
    return this.visible && timer ? this.steps.find(x => x.key === timer.next) : null;
  }

  prescription(row: TrainingLiftingRowDTO) {
    return (row.percentage == null ? '' : row.percentage + '% · ') + row.reps + ' reps';
  }

  get previousSet() {
    const key = this.timer?.set;
    const prior = this.steps.find(x => x.key === key);
    return prior ? prior.exercise + ' · ' + this.prescription(prior.row) : '';
  }

  discardRest() {
    if (this.timer) this.rest.clear();
    this.pendingSeconds = null;
    this.restError = '';
  }

  async finishRest(scroll = true) {
    const timer = this.timer;
    if (!timer) return true;
    const prior = this.steps.find(x => x.key === timer.set);
    if (!prior || !this.assignmentId || this.endingRest) return false;
    this.endingRest = true;
    this.pendingSeconds ??= Math.min(172800, Math.max(0, Math.floor(((timer.pausedAt ?? Date.now()) - timer.started) / 1000)));
    this.restError = '';
    try {
      const result = await this.trainingApi.saveLiftingRest(this.assignmentId, prior.row.id, prior.set.set_number, this.pendingSeconds);
      if (!result.ok) throw new Error();
      prior.set.actual_rest_seconds = result.actual_rest_seconds;
      if (this.timer?.set === timer.set) this.discardRest();
      if (scroll && this.visible) document.getElementById('lift-' + this.assignmentId + '-' + timer.next)?.scrollIntoView({block: 'center'});
      return true;
    } catch {
      this.restError = 'No se pudo guardar el descanso. Vuelve a intentarlo.';
      if (this.timer) this.rest.expanded.set(true);
      return false;
    } finally {
      this.endingRest = false;
    }
  }

  async saveLiftingSetStatus(row: TrainingLiftingRowDTO, set: TrainingLiftingSetStatusDTO, status: 'completed' | 'failed') {
    if (!this.assignmentId || this.savingLiftingKey || this.endingRest) return;
    const key = this.liftingSetKey(row.id, set.set_number);
    const first = !set.status;
    const owner = this.owner;
    const seconds = row.rest_seconds ?? 120;
    if (first && seconds > 0) this.rest.prepareAudio();
    this.savingLiftingKey = key;
    this.errorMsg = null;
    const reps = status === 'completed' ? row.reps : Math.max(0, row.reps - 1);
    const reason = status === 'failed' ? 'athlete_marked_failed' : null;
    try {
      if (first && this.timer && !await this.finishRest(false)) return;
      const res = await this.trainingApi.saveLiftingSet(this.assignmentId, {
        lifting_row_id: row.id, set_number: set.set_number, status, actual_reps: reps, failure_reason: reason,
      });
      if (!res?.ok) {
        this.errorMsg = res?.message ?? 'No se pudo registrar la serie';
        return;
      }
      const log = res.data?.log;
      set.status = log?.status ?? status;
      set.actual_reps = log?.actual_reps ?? reps;
      set.failure_reason = log?.failure_reason ?? reason;
      set.notes = log?.notes ?? set.notes;
      set.logged_at = log?.logged_at ?? set.logged_at;
      this.applyProgress(res.data?.progress);
      this.applyAssignmentStatus(res.data?.assignment?.status);
      const index = this.steps.findIndex(x => x.key === key);
      if (first && index >= 0) {
        const info = this.liftingInfo[this.steps[index].blockId];
        info.folded = ++info.done === info.total;
        const next = this.steps.slice(index + 1).find(x => !x.set.status) ?? this.steps.find(x => !x.set.status);
        this.nextKey = next?.key ?? '';
        if (next && seconds > 0 && owner && owner === this.owner && this.rest.enabled()) {
          this.rest.start(owner, this.execution, key, {seconds, next: next.key});
          return;
        }
      }
      void this.showSuccessToast(status === 'completed' ? 'Set completado' : 'Set actualizado');
    } catch (e: any) {
      this.errorMsg = e?.message ?? 'Error registrando la serie';
    } finally {
      this.savingLiftingKey = null;
    }
  }

  goBack() {
    this.router.navigate(['/tabs/tab1']);
  }
  youtubeEmbedUrl(url: string | null): SafeResourceUrl {
  const embed = this.toYoutubeEmbed(url);
  return this.sanitizer.bypassSecurityTrustResourceUrl(embed);
}

isNativeYoutubeVideo(url: string | null): boolean {
  return Capacitor.isNativePlatform() && this.isYoutubeUrl(url);
}

async openYoutubeVideo(url: string | null): Promise<void> {
  if (!url) {
    return;
  }

  await Browser.open({
    url,
    presentationStyle: 'fullscreen',
  });
}

private toYoutubeEmbed(url: string | null): string {
  if (!url) return '';

  try {
    const u = new URL(url);
    let id: string | null = null;

    // youtube.com/watch?v=XXXX
    if (u.hostname.includes('youtube.com')) {
      id = u.searchParams.get('v');

      // youtube.com/embed/XXXX
      const parts = u.pathname.split('/').filter(Boolean);
      if (!id && parts[0] === 'embed' && parts[1]) id = parts[1];
      if (!id && parts[0] === 'shorts' && parts[1]) id = parts[1];
    }

    // youtu.be/XXXX
    if (u.hostname.includes('youtu.be')) {
      id = u.pathname.split('/').filter(Boolean)[0] ?? null;
    }

    if (id) {
      return this.buildYoutubeEmbedUrl(id);
    }

    // si no se reconoce, intenta usar tal cual
    return url;
  } catch {
    return url;
  }
}

private isYoutubeUrl(url: string | null): boolean {
  if (!url) {
    return false;
  }

  try {
    const parsed = new URL(url);
    return parsed.hostname.includes('youtube.com') || parsed.hostname.includes('youtu.be');
  } catch {
    return false;
  }
}

private buildYoutubeEmbedUrl(id: string): string {
  const params = new URLSearchParams({
    playsinline: '1',
    rel: '0',
    origin: 'https://coach.training-flow.com',
  });

  return `https://www.youtube.com/embed/${encodeURIComponent(id)}?${params.toString()}`;
}


  // =========================
  // Acciones (conectar después)
  // =========================
  async onStart() {
    if (!this.assignmentId) return;

    try {
      const res = await this.trainingApi.start(this.assignmentId);
      if (res?.ok) {
        // recargar para refrescar status
        await this.loadDetails();
      }
    } catch (e: any) {
      this.errorMsg = e?.message ?? 'Error iniciando entrenamiento';
    }
  }

  async onComplete() {
    if (!this.assignmentId) return;

    try {
      const res = await this.trainingApi.complete(this.assignmentId);
      if (res?.ok) {
        this.discardRest();
        await this.loadDetails();
      }
    } catch (e: any) {
      this.errorMsg = e?.message ?? 'Error completando entrenamiento';
    }
  }
  onAddResult(section: TrainingSectionDTO) {
  // abre/cierra estilo acordeón
  if (this.expandedSectionId === section.id) {
    this.cancelResultEdit();
    return;
  }
 

  this.expandedSectionId = section.id;

  // si ya existe un result, precarga
  this.editingResultValue = section.result?.value ?? '';
  this.editingResultNotes = section.result?.notes ?? '';
}


 async onMarkCompleted(section: TrainingSectionDTO) {
  if (!this.assignmentId) return;
  if (this.isSectionSaving(section.id)) return;

  this.savingSectionId = section.id;
  this.errorMsg = null;
  try {
    const res = await this.trainingApi.completeSection(this.assignmentId, section.id);

    if (res?.ok) {
      this.syncSectionCompletion(section, true);
      this.applyProgress(res.data?.progress);
      this.applyAssignmentStatus(res.data?.status);
      await this.showSuccessToast('Sección completada');
      return;
    }

    this.errorMsg = 'No se pudo completar la sección';
  } catch (e: any) {
    this.errorMsg = e?.message ?? 'Error completando sección';
  } finally {
    this.savingSectionId = null;
  }
}
cancelResultEdit() {
  this.expandedSectionId = null;
  this.editingResultValue = '';
  this.editingResultNotes = '';
}
async saveSectionResult(section: TrainingSectionDTO) {
  if (!this.assignmentId) return;
  if (this.isSectionSaving(section.id)) return;
  
  // Forzamos a TS a tratarlo como número para la API
  const assignmentId = this.assignmentId as number;

  const value = (this.editingResultValue ?? '').toString().trim();
  if (!value) {
    this.errorMsg = 'Captura un resultado.';
    return;
  }

  if (!section.result_type) {
    this.errorMsg = 'Esta sección no tiene tipo de resultado configurado.';
    this.savingResult = false;
    return;
  }

  this.savingResult = true;
  this.savingSectionId = section.id;
  this.errorMsg = null;

  try {
    const res = await this.trainingApi.saveSectionResult(assignmentId, section.id, {
      training_assignment_id: assignmentId,
      result_type: section.result_type,
      value,
      notes: (this.editingResultNotes ?? '').trim() || null,
    });

    if (!res?.ok) {
      this.errorMsg = res?.message ?? 'No se pudo guardar el resultado';
      return;
    }

    const saved = res.data ?? {};
    const savedNotes = saved.notes ?? ((this.editingResultNotes ?? '').trim() || null);
    const recordedAt = saved.recorded_at ?? saved.updated_at ?? new Date().toISOString();

    section.result = {
      value: saved.value ?? value,
      unit: saved.unit ?? section.unit ?? null,
      notes: savedNotes,
      recorded_at: recordedAt,
      completed_at: recordedAt,
    };

    this.syncSectionCompletion(section, true);
    this.applyProgress(saved.progress);
    this.applyAssignmentStatus(saved.status);

    // 2. Verificamos progreso usando la estructura de tu JSON
    const progress = this.detail?.progress;

    if (progress?.pct === 100 && this.detail?.status !== 'completed') {
      await this.completeTraining();
    }

    this.cancelResultEdit();
    await this.showSuccessToast('Resultado guardado');
  } catch (e: any) {
    console.error('[saveSectionResult] ERROR', e);
    this.errorMsg = e?.message ?? 'Error guardando resultado';
  } finally {
    this.savingResult = false;
    this.savingSectionId = null;
  }
}
async completeTraining() {
  if (!this.assignmentId) return;

  try {
    console.log('¡Entrenamiento completado! Actualizando estado...');
    const res = await this.trainingApi.complete(this.assignmentId as number);
    
    if (res.ok && this.detail) {
      this.discardRest();
      this.detail.status = 'completed'; 
      console.log('Estado actualizado a completed en la UI');
    }
  } catch (e) {
    console.error('No se pudo marcar como completado', e);
  }
}
onEditResult(section: TrainingSectionDTO) {
  if (!section.accepts_results) return;

  this.expandedSectionId = section.id;
  this.editingResultValue = section.result?.value ?? '';
  this.editingResultNotes = section.result?.notes ?? '';
}



}
