import { CommonModule } from '@angular/common';
import { Component, EventEmitter, inject, Input, Output } from '@angular/core';
import { IonModal } from '@ionic/angular/standalone';
import { SeriesRestService, clockText } from '../services/series-rest.service';

@Component({
  selector: 'app-series-rest',
  standalone: true,
  imports: [CommonModule, IonModal],
  templateUrl: './series-rest.component.html',
  styleUrls: ['./series-rest.component.scss'],
})
export class SeriesRestComponent {
  readonly rest = inject(SeriesRestService);
  readonly clock = clockText;
  @Input() number = 1;
  @Input() total = 1;
  @Input() exercise = '';
  @Input() prescription = '';
  @Input() previous = '';
  @Input() hideDock = false;
  @Input() endingRest = false;
  @Input() restError = '';
  @Output() finish = new EventEmitter<void>();
  @Output() discard = new EventEmitter<void>();
}
