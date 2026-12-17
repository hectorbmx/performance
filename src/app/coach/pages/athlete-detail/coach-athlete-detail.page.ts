import { workoutCoverForSession, useWorkoutCoverOnError } from 'src/app/workout-covers';
import { CommonModule } from '@angular/common';
import { Component, ElementRef, ViewChild } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import {
  IonBackButton,
  IonButton,
  IonButtons,
  IonChip,
  IonContent,
  IonHeader, IonFooter,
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
  IonToggle,
  IonToolbar,
  AlertController,
  ToastController,
} from '@ionic/angular/standalone';
import { addIcons } from 'ionicons';
import {
  barbellOutline,
  cardOutline,
  calendarOutline,
  closeCircleOutline,
  closeOutline,
  createOutline, pencilOutline, trashOutline, addOutline, timeOutline, statsChartOutline, flagOutline, personOutline, mailOutline, callOutline, checkmarkOutline,
  peopleOutline,
  refreshOutline,
  saveOutline,
  settingsOutline,
  warningOutline,
} from 'ionicons/icons';
import {
  CoachAthleteDTO,
  CoachAthleteMembershipDTO,
  CoachAthletePaymentPayload,
  CoachAthletePayload,
  CoachAthleteTrainingDTO,
  CoachAthleteTrainingSummary,
  CoachAthletesService,
} from 'src/app/services/coach-athletes.service';
import { CoachTrainingPayload, CoachTrainingsService } from 'src/app/services/coach-trainings.service';
import { CoachPlanDTO, CoachPlansService } from 'src/app/services/coach-plans.service';
import { TrainingFormModalComponent } from '../../components/training-form-modal/training-form-modal.component';

@Component({
  selector: 'app-coach-athlete-detail',
  standalone: true,
  templateUrl: './coach-athlete-detail.page.html',
  styleUrls: ['./coach-athlete-detail.page.scss', './training-actions.scss', './plan-card.scss', './athlete-editor.scss'],
  imports: [
    CommonModule,
    FormsModule,
    IonBackButton,
    IonButton,
    IonButtons,
    IonChip,
    IonContent,
    IonHeader, IonFooter,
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
    IonToggle,
    IonToolbar,
    TrainingFormModalComponent,
  ],
})
export class CoachAthleteDetailPage {
  athlete: CoachAthleteDTO | null = null;
  failedAvatarUrl: string | null = null;
  trainings: CoachAthleteTrainingDTO[] = [];
  trainingSummary: CoachAthleteTrainingSummary | null = null;
  loading = false;
  loadingTrainings = false;
  loadingMore = false;
  trainingListError = false;
  nextTrainingPage: number | null = null;
  private listRequest = 0;
  private moreObserver?: IntersectionObserver;

  @ViewChild('moreTrainings')
  set moreTrainings(button: ElementRef<HTMLButtonElement> | undefined) {
    this.moreObserver?.disconnect();
    if (!button || this.trainingListError || typeof IntersectionObserver === 'undefined') return;
    const target = button.nativeElement;
    this.moreObserver = new IntersectionObserver(entries => {
      if (target.isConnected && entries.some(entry => entry.isIntersecting)) void this.loadMoreTrainings();
    });
    this.moreObserver.observe(target);
  }

  ngOnDestroy() {
    this.moreObserver?.disconnect();
    ++this.listRequest;
  }
  selectedAssignment: CoachAthleteTrainingDTO | null = null;
  trainingDetail: CoachTrainingPayload | null = null;
  loadingTrainingDetail = false;
  trainingDetailError: string | null = null;
  private trainingDetailRequest = 0;
  saving = false;
  isEditOpen = false;
  isAssignTrainingOpen = false;
  editingTraining: CoachTrainingPayload | null = null;
  sectionAction: 'add' | 'edit' | 'remove' | null = null;
  sectionId?: number;
  deletingTraining = false;

  get sharedTraining(): boolean {
    const detail = this.trainingDetail;
    return !!detail && (detail.visibility === 'free' || !!detail.assigned_group_ids?.length ||
      (detail.assigned_client_ids?.length ?? 0) > 1);
  }

  async editTraining(action: 'add' | 'edit' | 'remove' | null = null, sectionId?: number) {
    const detail = this.trainingDetail;
    if (!detail?.id || this.deletingTraining || this.isAssignTrainingOpen) return;
    if (action === 'remove') {
      if (detail.sections.length <= 1) {
        await this.toast('Agrega otra sección antes de eliminar la única que queda.', 'warning');
        return;
      }
      const section = detail.sections.find(item => item.id === sectionId);
      if (!section || !await this.confirmRemoval('Quitar sección', 'Se quitará «' + section.name +
        '» del borrador. Revisa y guarda para aplicar el cambio. Se pueden perder los registros de esa sección.', 'Quitar')) return;
    }
    if (this.trainingDetail !== detail) return;
    this.editingTraining = detail;
    this.sectionAction = action;
    this.sectionId = sectionId;
    this.isAssignTrainingOpen = true;
  }

  private async confirmRemoval(header: string, message: string, label: string) {
    const alert = await this.alerts.create({
      header, message: message + (this.sharedTraining ? ' Afectará a todos los atletas que usan este entrenamiento.' : ''),
      buttons: [{text: 'Cancelar', role: 'cancel'}, {text: label, role: 'destructive'}],
    });
    await alert.present();
    return (await alert.onDidDismiss()).role === 'destructive';
  }

  async deleteTraining() {
    const detail = this.trainingDetail;
    if (!detail?.id || this.deletingTraining) return;
    if (!await this.confirmRemoval('Eliminar entrenamiento', 'Se eliminará «' + detail.title +
      '» de la lista de entrenamientos y dejará de estar disponible para sus atletas.', 'Eliminar')) return;
    if (this.trainingDetail !== detail) return;
    this.deletingTraining = true;
    try {
      await this.trainingsApi.remove(detail.id);
      if (this.trainingDetail === detail) this.closeTraining();
      await this.loadTrainings();
      await this.toast('Entrenamiento eliminado.', 'success');
    } catch (error: any) {
      await this.toast(error?.message ?? 'No se pudo eliminar el entrenamiento.', 'danger');
    } finally {
      this.deletingTraining = false;
    }
  }
  isAssignPlanOpen = false;
  loadingPlans = false;
  assigningPlan = false;
  isPaymentOpen = false;
  recordingPayment = false;
  paymentMembership: CoachAthleteMembershipDTO | null = null;
  paymentError = '';
  paymentForm: CoachAthletePaymentPayload = {
    amount: null,
    discount: 0,
    payment_method: 'efectivo',
    payment_date: '',
    notes: '',
  };
  plans: CoachPlanDTO[] = [];
  planForm = {
    coach_client_plan_id: null as number | null,
    grace_days: null as number | null,
  };

  form: CoachAthletePayload = {
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    is_active: true,
  };

  constructor(
    private route: ActivatedRoute,
    private router: Router,
    private athletesApi: CoachAthletesService,
    private plansApi: CoachPlansService,
    private trainingsApi: CoachTrainingsService,
    private toastCtrl: ToastController,
    private alerts: AlertController,
  ) {
    addIcons({
      barbellOutline,
      cardOutline,
      calendarOutline,
      closeCircleOutline,
      closeOutline,
      createOutline, pencilOutline, trashOutline, addOutline, timeOutline, statsChartOutline, flagOutline, personOutline, mailOutline, callOutline, checkmarkOutline,
      peopleOutline,
      refreshOutline,
      saveOutline,
      settingsOutline,
      warningOutline,
    });
  }

  async ionViewWillEnter() {
    await this.load();
  }

  async load() {
    const id = Number(this.route.snapshot.paramMap.get('id'));
    if (!id) {
      await this.router.navigate(['/coach/athletes']);
      return;
    }

    this.loading = true;
    try {
      this.athlete = await this.athletesApi.show(id);
      this.failedAvatarUrl = null;
      this.form = {
        first_name: this.athlete.first_name ?? '',
        last_name: this.athlete.last_name ?? '',
        email: this.athlete.email ?? '',
        phone: this.athlete.phone ?? '',
        is_active: this.athlete.is_active,
      };
      await this.loadTrainings(id);
    } catch (err: any) {
      await this.toast(err?.message ?? 'No se pudo cargar el atleta.', 'danger');
    } finally {
      this.loading = false;
    }
  }

  async loadTrainings(id = this.athlete?.id) {
    if (!id) return;
    this.nextTrainingPage = null;
    this.trainings = [];
    this.trainingSummary = null;
    await this.fetchTrainings(id, 1);
  }

  async loadMoreTrainings() {
    if (!this.athlete || this.loadingMore || this.loadingTrainings || !this.nextTrainingPage) return;
    await this.fetchTrainings(this.athlete.id, this.nextTrainingPage);
  }

  private async fetchTrainings(id: number, page: number) {
    const request = ++this.listRequest;
    this.loadingTrainings = page === 1;
    this.loadingMore = page > 1;
    this.trainingListError = false;
    try {
      const { items, summary, nextPage } = await this.athletesApi.trainingsWithSummary(id, page, 5);
      if (request !== this.listRequest) return;
      const seen = new Set(this.trainings.map(item => item.assignment_id));
      this.trainings = [...this.trainings, ...items.filter(item => !seen.has(item.assignment_id))];
      this.trainingSummary = summary;
      this.nextTrainingPage = nextPage;
    } catch {
      if (request === this.listRequest) this.trainingListError = true;
    } finally {
      if (request === this.listRequest) this.loadingTrainings = this.loadingMore = false;
    }
  }

  async openTraining(item: CoachAthleteTrainingDTO): Promise<void> {
    this.selectedAssignment = item;
    this.trainingDetail = null;
    this.trainingDetailError = null;
    const request = ++this.trainingDetailRequest;
    if (!item.training?.id) {
      this.loadingTrainingDetail = false;
      this.trainingDetailError = 'Este entrenamiento ya no está disponible.';
      return;
    }
    this.loadingTrainingDetail = true;
    try {
      const detail = await this.trainingsApi.show(item.training.id);
      if (request === this.trainingDetailRequest) this.trainingDetail = detail;
    } catch (err: any) {
      if (request === this.trainingDetailRequest) {
        this.trainingDetailError = err?.message ?? 'No se pudo cargar el entrenamiento.';
      }
    } finally {
      if (request === this.trainingDetailRequest) this.loadingTrainingDetail = false;
    }
  }

  closeTraining(): void {
    ++this.trainingDetailRequest;
    this.selectedAssignment = null;
    this.trainingDetail = null;
    this.trainingDetailError = null;
    this.loadingTrainingDetail = false;
  }

  openEdit() {
    this.isEditOpen = true;
  }

  openAssignTraining() {
    this.editingTraining = null;
    this.sectionAction = null;
    this.sectionId = undefined;
    this.isAssignTrainingOpen = true;
  }

  closeAssignTraining() {
    this.isAssignTrainingOpen = false;
  }

  async onTrainingAssigned() {
    this.isAssignTrainingOpen = false;
    const selected = this.selectedAssignment;
    if (!this.editingTraining) {
      await this.loadTrainings();
    } else if (selected && this.selectedAssignment === selected) {
      await this.openTraining(selected);
      const detail = this.trainingDetail;
      if (!detail) return;
      for (const item of this.trainings) {
        if (item.training && item.training.id === detail.id) {
          item.training.title = detail.title;
          item.training.sections_count = detail.sections.length;
        }
      }
    }
  }

  async openAssignPlan() {
    this.isAssignPlanOpen = true;

    if (this.plans.length === 0) {
      this.loadingPlans = true;
      try {
        this.plans = (await this.plansApi.index()).filter((plan) => plan.status === 'active');
      } catch (err: any) {
        await this.toast(err?.message ?? 'No se pudieron cargar los planes.', 'danger');
      } finally {
        this.loadingPlans = false;
      }
    }
  }

  closeAssignPlan() {
    this.isAssignPlanOpen = false;
    this.planForm = { coach_client_plan_id: null, grace_days: null };
  }

  async assignPlan() {
    if (!this.athlete || !this.planForm.coach_client_plan_id) {
      await this.toast('Selecciona un plan.', 'warning');
      return;
    }

    this.assigningPlan = true;
    try {
      await this.athletesApi.assignPlan(this.athlete.id, {
        coach_client_plan_id: this.planForm.coach_client_plan_id,
        grace_days: this.planForm.grace_days,
      });
      await this.load();
      this.closeAssignPlan();
      await this.toast('Plan asignado. Quedo pendiente de pago.', 'success');
    } catch (err: any) {
      await this.toast(err?.message ?? 'No se pudo asignar el plan.', 'danger');
    } finally {
      this.assigningPlan = false;
    }
  }

  async save() {
    if (!this.athlete || !this.form.first_name.trim()) {
      await this.toast('El nombre es requerido.', 'warning');
      return;
    }

    this.saving = true;
    try {
      this.athlete = await this.athletesApi.update(this.athlete.id, this.form);
      this.isEditOpen = false;
      await this.toast('Atleta actualizado.', 'success');
    } catch (err: any) {
      await this.toast(err?.message ?? 'No se pudo guardar el atleta.', 'danger');
    } finally {
      this.saving = false;
    }
  }

  get pendingPaymentMemberships(): CoachAthleteMembershipDTO[] {
    if (!this.athlete) return [];

    const memberships = new Map<number, CoachAthleteMembershipDTO>();
    for (const membership of [this.athlete.active_membership, this.athlete.future_membership, this.athlete.latest_membership]) {
      if (membership && membership.status !== 'cancelled' && ['unpaid', 'past_due'].includes(membership.billing_status)) {
        memberships.set(membership.id, membership);
      }
    }
    return [...memberships.values()];
  }

  openPayment() {
    const membership = this.pendingPaymentMemberships[0];
    if (!membership) return;

    const today = new Date();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const day = String(today.getDate()).padStart(2, '0');
    this.paymentForm = {
      amount: null,
      discount: 0,
      payment_method: 'efectivo',
      payment_date: `${today.getFullYear()}-${month}-${day}`,
      notes: '',
    };
    this.selectPaymentMembership(membership.id);
    this.isPaymentOpen = true;
  }

  selectPaymentMembership(id: number) {
    this.paymentMembership = this.pendingPaymentMemberships.find((membership) => membership.id === id) ?? null;
    this.paymentForm.amount = this.paymentMembership?.price ?? null;
    this.paymentForm.discount = 0;
    this.paymentError = '';
  }

  canDismissPayment = async () => !this.recordingPayment;

  async recordPayment() {
    const athlete = this.athlete;
    const membership = this.paymentMembership;
    if (!athlete || !membership || this.recordingPayment) return;

    const { amount, discount, payment_date } = this.paymentForm;
    if (amount == null || !Number.isFinite(amount) || amount < 0 || (discount ?? 0) < 0 || (discount ?? 0) > amount || !payment_date) {
      this.paymentError = 'Indica un monto válido, un descuento que no supere el monto y la fecha de pago.';
      return;
    }

    this.recordingPayment = true;
    this.paymentError = '';
    let message: string;
    try {
      message = await this.athletesApi.recordPayment(athlete.id, membership.id, this.paymentForm);
      for (const item of [athlete.active_membership, athlete.future_membership, athlete.latest_membership]) {
        if (item?.id === membership.id) item.billing_status = 'paid';
      }
    } catch (err: any) {
      this.paymentError = err?.message ?? 'No se pudo registrar el pago.';
      return;
    } finally {
      this.recordingPayment = false;
    }

    this.isPaymentOpen = false;
    await this.toast(message, 'success');
  }

  initials(): string {
    return (this.athlete?.full_name || this.form.first_name || 'A').trim().charAt(0).toUpperCase();
  }

  statusLabel(): string {
    if (!this.athlete) return 'Cargando';
    if (!this.athlete.is_active) return 'Inactivo';
    return 'Activo';
  }

  get planMembership() {
    return this.athlete?.active_membership
      ?? this.athlete?.future_membership
      ?? this.athlete?.latest_membership
      ?? null;
  }

  get planCardState(): 'active' | 'renew' | 'assign' | 'scheduled' | 'pending' {
    const plan = this.planMembership;
    if (!plan || plan.status === 'cancelled') return 'assign';
    if (plan.status === 'expired' || (this.planDaysUntilExpiry ?? 0) < 0) return 'renew';
    if (plan.status === 'pending_payment') return 'pending';
    if (!this.athlete?.active_membership && this.athlete?.future_membership) return 'scheduled';
    return plan.status === 'active' ? 'active' : 'assign';
  }

  openPlanCard() {
    if (this.planCardState === 'pending' && this.pendingPaymentMemberships.length) {
      this.openPayment();
      return;
    }
    void this.openAssignPlan();
  }

  get planDaysUntilExpiry(): number | null {
    const endsAt = this.planMembership?.ends_at;
    if (!endsAt) return null;

    const endDay = Date.parse(endsAt);
    if (!Number.isFinite(endDay)) return null;

    const today = new Date();
    const currentDay = Date.UTC(today.getFullYear(), today.getMonth(), today.getDate());
    return Math.round((endDay - currentDay) / 86_400_000);
  }

  planName(): string {
    return this.planCardState === 'renew' ? this.planMembership?.plan_name || 'Plan vencido' : this.athlete?.active_membership?.plan_name || 'Sin plan asignado';
  }

  planStatus(): string {
    if (this.planCardState === 'renew') return 'Vencido';
    const membership = this.athlete?.active_membership;
    if (!membership) return 'Sin membresía activa';
    return `${this.billingLabel(membership.billing_status)} - vence ${membership.ends_at || 'sin fecha'}`;
  }

  futurePlanStatus(): string {
    const membership = this.athlete?.future_membership;
    if (!membership) return 'Sin plan futuro agendado';
    return `${membership.plan_name} - inicia ${membership.starts_at || 'sin fecha'}`;
  }

  selectedPlanPreview(): string {
    const plan = this.plans.find((item) => item.id === this.planForm.coach_client_plan_id);
    if (!plan) return 'Selecciona un plan para calcular la proxima membresia.';

    const baseDate = this.planCardState === 'renew' ? null : this.athlete?.future_membership?.ends_at || this.athlete?.active_membership?.ends_at;
    const startsAt = baseDate ? this.addDays(baseDate, 1) : new Date();
    const endsAt = this.addDays(startsAt, plan.billing_cycle_days);

    return `Inicia ${this.formatDate(startsAt)} - termina ${this.formatDate(endsAt)} - queda pendiente de pago`;
  }

  appAccessLabel(): string {
    if (!this.athlete?.email) return 'Sin correo para acceso app';
    return this.athlete.app_account?.activated_at ? 'Cuenta app activada' : 'Cuenta app pendiente de activacion';
  }

  trainingTitle(item: CoachAthleteTrainingDTO): string {
    return item.training?.title || 'Entrenamiento sin titulo';
  }

  trainingMeta(item: CoachAthleteTrainingDTO): string {
    const sections = item.training?.sections_count ?? 0;
    const date = item.scheduled_for || 'Sin fecha';
    return `${sections} secciones - ${date}`;
  }

  readonly coverFor = workoutCoverForSession;
  readonly fallbackCover = useWorkoutCoverOnError;
  readonly trainingLabels: Record<string, string> = {
    beginner: 'Principiante', intermediate: 'Intermedio', advanced: 'Avanzado',
    strength: 'Fuerza', cardio: 'Cardio', technique: 'Técnica', mobility: 'Movilidad', mixed: 'Mixto',
    fitness: 'Fitness', functional_fitness: 'Funcional', weightlifting: 'Halterofilia', home_training: 'En casa',
  };

  trainingStatusClass(item: CoachAthleteTrainingDTO): string {
    if (item.status === 'completed') return 'done';
    if (item.status === 'in_progress') return 'progress';
    if (item.status === 'cancelled' || item.status === 'skipped') return 'muted';
    return 'scheduled';
  }

  openWorkoutProgress(): void { if (this.athlete) void this.router.navigate(['/coach/athletes',this.athlete.id,'progress']); }



  openCalendar(): void {
    if (this.athlete) {
      this.router.navigate(['/coach/athletes', this.athlete.id, 'calendar']);
    }
  }

  private addDays(date: string | Date, days: number): Date {
    const base = typeof date === 'string' ? new Date(`${date}T00:00:00`) : new Date(date);
    base.setDate(base.getDate() + days);
    return base;
  }

  private formatDate(date: Date): string {
    return date.toLocaleDateString('es-MX', { day: '2-digit', month: '2-digit', year: 'numeric' });
  }

  private billingLabel(status: string): string {
    if (status === 'paid') return 'Pagado';
    if (status === 'unpaid') return 'Pendiente de pago';
    if (status === 'past_due') return 'Vencido';
    if (status === 'cancelled') return 'Cancelado';
    return status;
  }

  private async toast(message: string, color: 'success' | 'danger' | 'warning' | 'medium' = 'medium') {
    const toast = await this.toastCtrl.create({
      message,
      color,
      duration: 2000,
      position: 'top',
    });
    await toast.present();
  }
}
