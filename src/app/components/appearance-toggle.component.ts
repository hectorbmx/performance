import { Component, inject } from '@angular/core';
import { IonIcon } from '@ionic/angular/standalone';
import { addIcons } from 'ionicons';
import { moonOutline, sunnyOutline } from 'ionicons/icons';
import { AppearanceService } from '../services/appearance.service';

@Component({
  selector: 'app-appearance-toggle',
  imports: [IonIcon],
  template: `
    <button type="button" [attr.aria-label]="appearance.dark() ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
            [title]="appearance.dark() ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'" (click)="appearance.toggle()">
      <ion-icon [name]="appearance.dark() ? 'sunny-outline' : 'moon-outline'" aria-hidden="true"></ion-icon>
    </button>
  `,
  styles: [`
    :host { display: inline-flex; }
    button { width: 44px; height: 44px; display: grid; place-items: center; border: 1px solid var(--app-border); border-radius: 50%; background: var(--app-card); color: var(--app-text); }
    button:focus-visible { outline: 2px solid var(--app-primary); outline-offset: 2px; }
    ion-icon { font-size: 21px; }
  `],
})
export class AppearanceToggleComponent {
  readonly appearance = inject(AppearanceService);

  constructor() {
    addIcons({ moonOutline, sunnyOutline });
  }
}

