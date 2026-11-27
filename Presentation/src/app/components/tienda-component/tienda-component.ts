import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { MatIconModule } from '@angular/material/icon';
import { MedicamentoModel, sirvePara, textoPeso, urlImagen } from '../../shared/models/medicamento-model';
import { MascotaModel } from '../../shared/models/mascota-model';
import { MascotaService } from '../../shared/services/mascota-service';
import { DIAS_PARA_RETIRAR } from '../../shared/models/venta-model';
import { VentaService } from '../../shared/services/venta-service';
import { UiService } from '../../shared/services/ui-service';
import { ColonesPipe } from '../../shared/helpers/pipes/colones-pipe';

interface LineaCarrito {
  producto: MedicamentoModel;
  cantidad: number;
}

// Tienda en línea del cliente: encarga productos de venta libre y los retira y paga en la clínica.
// Las unidades quedan apartadas; si no lo retira en DIAS_PARA_RETIRAR días hábiles, el pedido se cancela solo.
@Component({
  imports: [FormsModule, RouterLink, MatIconModule, ColonesPipe],
  selector: 'app-tienda-component',
  styleUrl: './tienda-component.css',
  templateUrl: './tienda-component.html',
})
export class TiendaComponent implements OnInit {
  readonly srv = inject(VentaService);
  private readonly ui = inject(UiService);
  private readonly router = inject(Router);
  private readonly srvMascota = inject(MascotaService);

  readonly urlImagen = urlImagen;
  readonly textoPeso = textoPeso;

  readonly diasParaRetirar = DIAS_PARA_RETIRAR;
  readonly productos = signal<MedicamentoModel[]>([]);
  readonly cargando = signal(true);
  readonly busqueda = signal('');
  readonly categoria = signal('');
  readonly especie = signal('');
  // Mascota del cliente: filtra por su especie y su peso
  readonly mascotas = signal<MascotaModel[]>([]);
  readonly mascotaId = signal('');
  readonly mascota = computed(() => this.mascotas().find((m) => String(m.id) === this.mascotaId()) ?? null);
  // Producto abierto en el detalle
  readonly detalle = signal<MedicamentoModel | null>(null);
  readonly carrito = signal<LineaCarrito[]>([]);
  readonly nota = signal('');
  readonly enviando = signal(false);

  // Categorías y especies que tienen productos en la tienda
  readonly categorias = computed(() => [...new Set(this.productos().map((p) => p.categoria ?? ''))].filter((c) => c).sort());
  readonly especies = computed(() => [...new Set(this.productos().flatMap((p) => (p.especies ?? '').split(', ')))]
    .filter((e) => e).sort());

  readonly visibles = computed(() => {
    const texto = this.busqueda().trim().toLowerCase();
    const mascota = this.mascota();
    const especie = mascota?.especie ?? (this.especie() || null);
    const peso = mascota?.peso_kg ? Number(mascota.peso_kg) : null;
    return this.productos().filter((p) =>
      (!texto || `${p.nombre} ${p.contenido} ${p.marca} ${p.descripcion ?? ''}`.toLowerCase().includes(texto))
      && (!this.categoria() || p.categoria === this.categoria())
      && sirvePara(p, especie, peso));
  });
  readonly total = computed(() => this.carrito()
    .reduce((suma, l) => suma + l.cantidad * Number(l.producto.precio), 0));
  readonly unidades = computed(() => this.carrito().reduce((suma, l) => suma + l.cantidad, 0));
  // Pedidos del cliente que esperan a que los retire (se muestran en el botón "Ver mis pedidos")
  readonly porRetirar = computed(() => this.srv.lista.value()?.pagination?.total ?? 0);

  ngOnInit(): void {
    this.cargarCatalogo();
    this.srv.filtrar({ estado: 'Pendiente' }, 0, 1);
    this.srvMascota.todos().subscribe({ next: (r) => this.mascotas.set(r.data) });
  }

  elegirMascota(id: string) {
    this.mascotaId.set(id);
    if (id) {
      this.especie.set('');
    }
  }

  limpiarFiltros() {
    this.busqueda.set('');
    this.categoria.set('');
    this.especie.set('');
    this.mascotaId.set('');
  }

  cargarCatalogo() {
    this.cargando.set(true);
    this.srv.tienda().subscribe({
      next: (r) => {
        this.productos.set(r.data);
        this.cargando.set(false);
      },
      error: (e) => {
        this.cargando.set(false);
        this.ui.error(e);
      },
    });
  }

  enCarrito(p: MedicamentoModel): number {
    return this.carrito().find((l) => l.producto.id === p.id)?.cantidad ?? 0;
  }

  // Las condiciones del pedido se muestran una vez, al agregar el primer producto
  private avisoAceptado = this.leerAviso();

  private leerAviso(): boolean {
    try {
      return sessionStorage.getItem('aviso_pedido') === '1';
    } catch {
      return false;
    }
  }

  private mostrarAviso() {
    this.ui.aviso('Cómo funciona su pedido',
      `• Las unidades quedan apartadas para usted.\n` +
      `• Retírelo y páguelo en la clínica en los próximos ${DIAS_PARA_RETIRAR} días hábiles ` +
      `(no cuentan domingos ni feriados).\n` +
      `• Puede pagar con efectivo, tarjeta o SINPE Móvil.\n` +
      `• Si no lo retira a tiempo, el pedido se cancela solo.`,
      'shopping_bag', 'Entendido').subscribe(() => {
        this.avisoAceptado = true;
        try {
          sessionStorage.setItem('aviso_pedido', '1');
        } catch {
          // sin almacenamiento: se volverá a mostrar la próxima vez, no pasa nada
        }
      });
  }

  // Suma o resta unidades sin pasar de las existencias
  cambiar(p: MedicamentoModel, delta: number) {
    if (delta > 0 && !this.carrito().length && !this.avisoAceptado) {
      this.mostrarAviso();
    }
    const nueva = Math.min(Math.max(this.enCarrito(p) + delta, 0), Number(p.stock));
    this.carrito.update((lista) => {
      const sin = lista.filter((l) => l.producto.id !== p.id);
      return nueva > 0 ? [...sin, { producto: p, cantidad: nueva }] : sin;
    });
  }

  quitar(p: MedicamentoModel) {
    this.carrito.update((lista) => lista.filter((l) => l.producto.id !== p.id));
  }

  subtotal(l: LineaCarrito): number {
    return l.cantidad * Number(l.producto.precio);
  }

  pocos(p: MedicamentoModel): boolean {
    return Number(p.stock) <= 5;
  }

  enviar() {
    if (!this.carrito().length || this.enviando()) {
      return;
    }
    this.ui.confirmar(
      `¿Enviar el pedido de ${this.unidades()} ${this.unidades() === 1 ? 'producto' : 'productos'} por ` +
      `${new ColonesPipe().transform(this.total())}?`, 'Sí, enviar pedido')
      .subscribe((ok) => {
        if (!ok) {
          return;
        }
        this.enviando.set(true);
        this.srv.pedir({
          observaciones: this.nota().trim() || undefined,
          detalles: this.carrito().map((l) => ({ medicamento_id: l.producto.id!, cantidad: l.cantidad })),
        }).subscribe({
          next: () => {
            this.enviando.set(false);
            this.ui.exito('Pedido enviado: lo esperamos en la clínica');
            this.carrito.set([]);
            this.nota.set('');
            this.router.navigate(['/mis-pedidos']);
          },
          error: (e) => {
            this.enviando.set(false);
            this.ui.error(e);
            this.cargarCatalogo();
          },
        });
      });
  }
}
