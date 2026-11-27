import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatTableModule } from '@angular/material/table';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatDialog } from '@angular/material/dialog';
import { VerFotoMascota } from '../forms/ver-foto-mascota/ver-foto-mascota';
import { MedicamentoService } from '../../shared/services/medicamento-service';
import { UiService } from '../../shared/services/ui-service';
import { AuthService } from '../../shared/services/auth-service';
import { CategoriaMedicamentoModel, MedicamentoModel, PRESENTACIONES, textoPeso, urlImagen } from '../../shared/models/medicamento-model';
import { EspecieModel } from '../../shared/models/mascota-model';
import { CampoForm } from '../../shared/models/interfaces';
import { EspecieService } from '../../shared/services/especie-service';
import { Roles } from '../../shared/models/roles';
import { ColonesPipe } from '../../shared/helpers/pipes/colones-pipe';
import { esActivo } from '../../shared/helpers/utilidades';

function campos(marcas: string[], categorias: CategoriaMedicamentoModel[], especies: EspecieModel[]): CampoForm[] {
  return [
    { nombre: 'nombre', etiqueta: 'Nombre comercial', tipo: 'text', requerido: true, max: 100,
      patron: /^.{2,}$/, mensajePatron: 'Mínimo 2 caracteres' },
    { nombre: 'marca', etiqueta: 'Marca o laboratorio', tipo: 'text', requerido: true, max: 80,
      ayuda: marcas.length ? `Registradas: ${marcas.join(', ')}` : undefined },
    { nombre: 'categoria_id', etiqueta: 'Categoría', tipo: 'select', requerido: true, numerico: true,
      opciones: categorias.map((c) => ({ valor: c.id, texto: c.nombre })) },
    { nombre: 'presentacion', etiqueta: 'Presentación', tipo: 'select', requerido: true,
      opciones: PRESENTACIONES.map((p) => ({ valor: p, texto: p })), porDefecto: 'Tableta' },
    { nombre: 'contenido', etiqueta: 'Contenido', tipo: 'text', requerido: true, max: 60,
      ayuda: 'Concentración o rango de peso. Ej.: 16 mg, Perros hasta 10 kg' },
    { nombre: 'descripcion', etiqueta: 'Descripción', tipo: 'textarea', max: 255,
      ayuda: 'Para qué sirve, en palabras sencillas (se muestra en la tienda)' },
    { nombre: 'especies', etiqueta: 'Para qué especies', tipo: 'casillas', requerido: true, numerico: true,
      opciones: especies.map((e) => ({ valor: e.id!, texto: e.nombre })) },
    { nombre: 'peso_min_kg', etiqueta: 'Peso mínimo del animal (kg)', tipo: 'number',
      patron: /^\d+(\.\d{1,2})?$/, mensajePatron: 'Peso inválido', ayuda: 'Vacío = sin mínimo' },
    { nombre: 'peso_max_kg', etiqueta: 'Peso máximo del animal (kg)', tipo: 'number',
      patron: /^\d+(\.\d{1,2})?$/, mensajePatron: 'Peso inválido', ayuda: 'Vacío = sin máximo' },
    { nombre: 'imagen', etiqueta: 'Imagen', tipo: 'text', max: 255,
      patron: /^[a-z0-9/_.-]+\.(webp|jpg|jpeg|png)$/, mensajePatron: 'Ruta en minúsculas, sin espacios, terminada en .webp, .jpg o .png',
      ayuda: 'Ruta dentro de public/imagenes. Ej.: medicamentos/antipulgas-garrapatas/nexgard-2-4kg-perro.webp' },
    { nombre: 'precio', etiqueta: 'Precio por unidad (₡)', tipo: 'number', requerido: true,
      patron: /^\d+(\.\d{1,2})?$/, mensajePatron: 'Precio inválido' },
    { nombre: 'stock', etiqueta: 'Existencias iniciales', tipo: 'number', requerido: true, soloCrear: true,
      patron: /^\d+$/, mensajePatron: 'Número entero', porDefecto: 0,
      ayuda: 'Después se suman con "Entrada de inventario"' },
    { nombre: 'stock_minimo', etiqueta: 'Stock mínimo', tipo: 'number', requerido: true,
      patron: /^\d+$/, mensajePatron: 'Número entero', porDefecto: 5,
      ayuda: 'Por debajo de este número se marca para volver a pedir' },
    { nombre: 'activo', etiqueta: 'Disponible para recetar y vender', tipo: 'checkbox', porDefecto: true },
    { nombre: 'venta_libre', etiqueta: 'Venta libre (los clientes lo pueden encargar en línea)', tipo: 'checkbox', porDefecto: false,
      ayuda: 'No marque medicamentos que necesitan receta o que aplica el veterinario (vacunas)' },
  ];
}

const CAMPOS_ENTRADA: CampoForm[] = [
  { nombre: 'cantidad', etiqueta: 'Unidades que llegaron', tipo: 'number', requerido: true,
    patron: /^[1-9]\d*$/, mensajePatron: 'Debe ser un número entero mayor que 0' },
];

// Inventario de medicamentos: el administrador lo mantiene; recepción solo consulta existencias
@Component({
  imports: [FormsModule, MatTableModule, MatIconModule, MatPaginatorModule, MatTooltipModule, ColonesPipe],
  selector: 'app-inventario-component',
  styleUrl: './inventario-component.css',
  templateUrl: './inventario-component.html',
})
export class InventarioComponent implements OnInit {
  readonly srv = inject(MedicamentoService);
  private readonly ui = inject(UiService);
  private readonly srvAuth = inject(AuthService);

  readonly esActivo = esActivo;
  readonly puedeEditar = computed(() => this.srvAuth.tieneRol(Roles.Admin));
  readonly urlImagen = urlImagen;
  readonly textoPeso = textoPeso;
  readonly columnas = computed(() => this.puedeEditar()
    ? ['imagen', 'nombre', 'categoria', 'marca', 'precio', 'stock', 'activo', 'botonera']
    : ['imagen', 'nombre', 'categoria', 'marca', 'precio', 'stock', 'activo']);

  filtro = { nombre: '', marca: '', categoria_id: '', especie_id: '', activo: '', stock_bajo: false };
  size = 10;
  pagina = 0;

  readonly datos = computed(() => this.srv.lista.value()?.data ?? []);
  readonly total = computed(() => this.srv.lista.value()?.pagination?.total ?? 0);
  private readonly marcas = signal<string[]>([]);
  readonly categorias = signal<CategoriaMedicamentoModel[]>([]);
  readonly especies = signal<EspecieModel[]>([]);
  private readonly srvEspecie = inject(EspecieService);
  private readonly dialog = inject(MatDialog);

  ngOnInit(): void {
    this.buscar();
    this.srv.categorias().subscribe({ next: (r) => this.categorias.set(r.data) });
    this.srvEspecie.todos().subscribe({ next: (r) => this.especies.set(r.data) });
    if (this.puedeEditar()) {
      this.srv.marcas().subscribe({ next: (r) => this.marcas.set(r.data.map((m) => m.nombre)) });
    }
  }

  buscar(pagina = 0) {
    this.pagina = pagina;
    this.srv.filtrar({ ...this.filtro, stock_bajo: this.filtro.stock_bajo || '' }, pagina * this.size, this.size);
  }

  cambiarPagina(e: PageEvent) {
    this.size = e.pageSize;
    this.buscar(e.pageIndex);
  }

  limpiar() {
    this.filtro = { nombre: '', marca: '', categoria_id: '', especie_id: '', activo: '', stock_bajo: false };
    this.buscar();
  }

  esBajo(m: MedicamentoModel): boolean {
    return esActivo(m.stock_bajo);
  }

  nuevo() {
    this.ui.formulario('Nuevo medicamento', this.camposForm()).subscribe((d) => d && this.guardar(d));
  }

  editar(m: MedicamentoModel) {
    // "especies" viene como texto ("Perro, Gato"); el formulario usa los id
    this.ui.formulario('Editar medicamento', this.camposForm(), { ...m, especies: m.especie_ids ?? '' })
      .subscribe((d) => d && this.guardar(d, m.id));
  }

  // Al tocar la miniatura se ve la imagen en grande (el mismo visor de las fotos de mascotas)
  verImagen(m: MedicamentoModel) {
    const url = urlImagen(m);
    if (!url) {
      return;
    }
    const peso = textoPeso(m);
    const detalle = [m.marca, m.presentacion, m.especies, peso].filter(Boolean).join(' · ')
      + (m.descripcion ? `\n${m.descripcion}` : '');
    this.dialog.open(VerFotoMascota, {
      maxWidth: '95vw', width: '34rem', panelClass: 'dialogo-foto',
      data: { url, nombre: `${m.nombre} ${m.contenido}`, detalle, alt: `Imagen de ${m.nombre}` },
    });
  }

  private camposForm(): CampoForm[] {
    return campos(this.marcas(), this.categorias(), this.especies());
  }

  // Llegó mercadería del proveedor: se suman unidades al stock
  entrada(m: MedicamentoModel) {
    this.ui.formulario(`Entrada de inventario: ${m.nombre} ${m.contenido}`, CAMPOS_ENTRADA).subscribe((d) => {
      if (!d) {
        return;
      }
      this.srv.entrada(m.id!, Number(d['cantidad'])).subscribe({
        next: () => {
          this.ui.exito(`Se agregaron ${d['cantidad']} unidades`);
          this.srv.recargar();
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  // Si ya se recetó no se puede eliminar: se desactiva y deja de ofrecerse al atender
  cambiarEstado(m: MedicamentoModel) {
    const activo = !esActivo(m.activo);
    this.srv.actualizar(m.id!, { activo }).subscribe({
      next: () => {
        this.ui.exito(activo ? 'Medicamento activado' : 'Medicamento desactivado');
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }

  eliminar(m: MedicamentoModel) {
    this.ui.confirmar(`¿Eliminar "${m.nombre} ${m.contenido}"? Si ya se recetó, mejor desactívelo.`)
      .subscribe((ok) => {
        if (!ok) {
          return;
        }
        this.srv.eliminar(m.id!).subscribe({
          next: () => {
            this.ui.exito('Medicamento eliminado');
            this.srv.recargar();
          },
          error: (e) => this.ui.error(e),
        });
      });
  }

  private guardar(datos: Record<string, any>, id?: number) {
    const peticion = id ? this.srv.actualizar(id, datos) : this.srv.crear(datos);
    peticion.subscribe({
      next: () => {
        this.ui.exito(id ? 'Medicamento actualizado' : 'Medicamento agregado al inventario');
        this.srv.recargar();
        if (!this.marcas().includes(String(datos['marca']).trim())) {
          this.srv.marcas().subscribe({ next: (r) => this.marcas.set(r.data.map((m) => m.nombre)) });
        }
      },
      error: (e) => this.ui.error(e),
    });
  }
}
