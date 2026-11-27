import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { CitaModel } from '../../../shared/models/cita-model';
import { LineaReceta, MedicamentoModel } from '../../../shared/models/medicamento-model';
import { ServicioModel } from '../../../shared/models/servicio-model';
import { MEDICINA_GENERAL } from '../../../shared/models/veterinario-model';
import { CitaService } from '../../../shared/services/cita-service';
import { MedicamentoService } from '../../../shared/services/medicamento-service';
import { ServicioService } from '../../../shared/services/servicio-service';
import { VeterinarioService } from '../../../shared/services/veterinario-service';
import { UiService } from '../../../shared/services/ui-service';
import { ColonesPipe } from '../../../shared/helpers/pipes/colones-pipe';
import { FechaPipe } from '../../../shared/helpers/pipes/fecha-pipe';
import { esActivo } from '../../../shared/helpers/utilidades';

// Línea de la receta mientras se edita (el medicamento puede no estar elegido todavía)
interface LineaForm {
  medicamento_id: number | null;
  cantidad: number;
  dosis: string;
  entregado: boolean;
}

// El veterinario registra el diagnóstico/tratamiento, los servicios realizados y, si hace falta,
// los medicamentos recetados. La cita queda "Atendida" y cada servicio y medicamento entregado
// guarda el precio que tenía ese día.
@Component({
  imports: [FormsModule, MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule,
            MatIconModule, ColonesPipe, FechaPipe],
  selector: 'app-frm-atender',
  styleUrl: './frm-atender.css',
  templateUrl: './frm-atender.html',
})
export class FrmAtender implements OnInit {
  readonly data = inject<{ cita: CitaModel }>(MAT_DIALOG_DATA);
  private readonly dialogRef = inject(MatDialogRef<FrmAtender>);
  private readonly srvCita = inject(CitaService);
  private readonly srvServicio = inject(ServicioService);
  private readonly srvMedicamento = inject(MedicamentoService);
  private readonly srvVeterinario = inject(VeterinarioService);
  private readonly ui = inject(UiService);

  readonly servicios = signal<ServicioModel[]>([]);
  readonly elegidos = signal<number[]>([]);
  readonly observaciones = signal<string>(this.data.cita.observaciones ?? '');
  // Remisión opcional: el médico indica a qué especialidad debe ir la mascota.
  // Después la recepción o el dueño agendan la cita con el especialista.
  // Solo especialidades que hoy tienen al menos un veterinario activo (si no, nadie podría atender la remisión)
  readonly especialistas = signal<string[]>([]);
  readonly remitirA = signal<string>(this.data.cita.especialidad_remitida ?? '');

  // Receta (opcional)
  readonly medicamentos = signal<MedicamentoModel[]>([]);
  readonly receta = signal<LineaForm[]>([]);
  // Unidades que esta cita ya había sacado del inventario: vuelven al guardar de nuevo
  private readonly entregadoAntes = signal<Record<number, number>>({});

  readonly totalServicios = computed(() => this.servicios()
    .filter((s) => this.elegidos().includes(s.id!))
    .reduce((suma, s) => suma + Number(s.precio), 0));
  readonly totalMedicamentos = computed(() => this.receta()
    .filter((l) => l.entregado && l.medicamento_id !== null)
    .reduce((suma, l) => suma + l.cantidad * Number(this.medicamento(l.medicamento_id)?.precio ?? 0), 0));
  readonly total = computed(() => this.totalServicios() + this.totalMedicamentos());

  readonly recetaValida = computed(() => this.receta().every((_, i) => this.aviso(i) === ''));
  readonly valido = computed(() => this.observaciones().trim().length >= 3 && this.recetaValida());

  ngOnInit(): void {
    this.srvServicio.todos({ activo: true }).subscribe({
      next: (r) => this.servicios.set(r.data),
      error: (e) => this.ui.error(e),
    });
    this.srvVeterinario.todos({ activo: true }).subscribe({
      next: (r) => {
        const conMedico = new Set(r.data.map((v) => v.especialidad).filter((e) => e && e !== MEDICINA_GENERAL));
        // Una remisión ya guardada se sigue mostrando aunque ese especialista ya no esté activo
        if (this.remitirA()) {
          conMedico.add(this.remitirA());
        }
        this.especialistas.set([...conMedico].sort());
      },
      error: (e) => this.ui.error(e),
    });
    this.srvMedicamento.catalogo({ activo: true }).subscribe({
      next: (r) => this.medicamentos.update((lista) => this.unir(r.data, lista)),
      error: (e) => this.ui.error(e),
    });
    // Si ya estaba atendida se cargan los servicios y la receta que tenía
    this.srvCita.obtener(this.data.cita.id).subscribe({
      next: (r) => {
        this.elegidos.set((r.data.servicios ?? []).map((s) => Number(s.servicio_id)));

        const anteriores = r.data.medicamentos ?? [];
        this.receta.set(anteriores.map((m) => ({
          medicamento_id: Number(m.medicamento_id),
          cantidad: Number(m.cantidad),
          dosis: m.dosis,
          entregado: esActivo(m.entregado),
        })));
        const antes: Record<number, number> = {};
        anteriores.filter((m) => esActivo(m.entregado))
          .forEach((m) => antes[Number(m.medicamento_id)] = Number(m.cantidad));
        this.entregadoAntes.set(antes);
        // Un medicamento ya recetado que se desactivó después sigue apareciendo en la lista
        this.medicamentos.update((lista) => this.unir(lista, anteriores.map((m) => ({
          id: Number(m.medicamento_id), nombre: m.medicamento, marca: m.marca, presentacion: m.presentacion,
          contenido: m.contenido, precio: m.precio_unitario ?? 0, stock: 0, stock_minimo: 0,
        }))));
      },
    });
  }

  alternar(id: number, marcado: boolean) {
    this.elegidos.update((lista) => marcado ? [...lista, id] : lista.filter((x) => x !== id));
  }

  agregarMedicamento() {
    this.receta.update((lista) => [...lista, { medicamento_id: null, cantidad: 1, dosis: '', entregado: true }]);
  }

  quitarMedicamento(i: number) {
    this.receta.update((lista) => lista.filter((_, j) => j !== i));
  }

  cambiar<K extends keyof LineaForm>(i: number, campo: K, valor: LineaForm[K]) {
    this.receta.update((lista) => lista.map((l, j) => j === i ? { ...l, [campo]: valor } : l));
  }

  aNumero(valor: unknown): number {
    return Number(valor);
  }

  medicamento(id: number | null): MedicamentoModel | undefined {
    return this.medicamentos().find((m) => m.id === id);
  }

  // Unidades que se pueden entregar: el stock más lo que esta cita ya había sacado
  disponible(id: number | null): number {
    const m = this.medicamento(id);
    return m ? Number(m.stock) + (this.entregadoAntes()[m.id!] ?? 0) : 0;
  }

  // Mensaje de error de una línea de la receta ('' si está bien)
  aviso(i: number): string {
    const l = this.receta()[i];
    if (l.medicamento_id === null) {
      return 'Elija el medicamento.';
    }
    if (this.receta().some((otra, j) => j < i && otra.medicamento_id === l.medicamento_id)) {
      return 'Este medicamento ya está en la receta.';
    }
    if (!Number.isInteger(l.cantidad) || l.cantidad < 1 || l.cantidad > 1000) {
      return 'La cantidad debe ser un número entero entre 1 y 1000.';
    }
    if (l.dosis.trim().length < 3) {
      return 'Indique la dosis (ej.: 1 tableta cada 12 horas por 5 días).';
    }
    if (l.entregado && l.cantidad > this.disponible(l.medicamento_id)) {
      return `Solo hay ${this.disponible(l.medicamento_id)} en inventario. Desmarque "Se entrega aquí" si lo compra afuera.`;
    }
    return '';
  }

  guardar() {
    if (this.valido()) {
      const medicamentos: LineaReceta[] = this.receta().map((l) => ({
        medicamento_id: l.medicamento_id!,
        cantidad: l.cantidad,
        dosis: l.dosis.trim(),
        entregado: l.entregado,
      }));
      this.dialogRef.close({
        observaciones: this.observaciones().trim(),
        servicios: this.elegidos(),
        medicamentos,
        especialidad_remitida: this.remitirA(),   // '' = sin remisión
      });
    }
  }

  private unir(a: MedicamentoModel[], b: MedicamentoModel[]): MedicamentoModel[] {
    const ids = new Set(a.map((m) => m.id));
    return [...a, ...b.filter((m) => !ids.has(m.id))];
  }
}
