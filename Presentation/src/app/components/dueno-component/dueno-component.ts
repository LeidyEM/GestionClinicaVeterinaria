import { Component, computed, inject, OnInit } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatTableModule } from '@angular/material/table';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatTooltipModule } from '@angular/material/tooltip';
import { DuenoService } from '../../shared/services/dueno-service';
import { UiService } from '../../shared/services/ui-service';
import { DuenoModel } from '../../shared/models/dueno-model';
import { CampoForm } from '../../shared/models/interfaces';
import { esActivo, CEDULA, MENSAJE_CEDULA, TIPOS_IDENTIFICACION } from '../../shared/helpers/utilidades';
import { Router } from '@angular/router';
import { AuthService } from '../../shared/services/auth-service';
import { PERSONAL } from '../../shared/models/roles';
const CAMPOS: CampoForm[] = [
  { nombre: 'nombre_completo', etiqueta: 'Nombre completo', tipo: 'text', requerido: true, max: 150,
    patron: /^[A-Za-zÑñÁÉÍÓÚáéíóúÜü]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóúÜü]{2,}){1,4}$/, mensajePatron: 'Nombre y apellidos, solo letras' },
  { nombre: 'tipo_identificacion', etiqueta: 'Tipo de identificación', tipo: 'select', requerido: true,
    opciones: TIPOS_IDENTIFICACION, porDefecto: 'NACIONAL' },
  // La capa de negocio revisa que el número tenga el formato del tipo elegido
  { nombre: 'cedula', etiqueta: 'Cédula o DIMEX', tipo: 'text', requerido: true,
    patron: CEDULA, mensajePatron: MENSAJE_CEDULA, max: 12,
    ayuda: 'Cédula nacional: 9 dígitos. DIMEX: 11 o 12 dígitos. Sin guiones.' },
  { nombre: 'telefono', etiqueta: 'Teléfono', tipo: 'text', patron: /^[2-9][0-9]{3}-[0-9]{4}$/, mensajePatron: 'Formato ####-####' },
  { nombre: 'correo', etiqueta: 'Correo', tipo: 'email', max: 120,
    patron: /^[^\s@]+@[^\s@]+\.[^\s@]+$/, mensajePatron: 'Correo inválido' },
  { nombre: 'direccion', etiqueta: 'Dirección', tipo: 'textarea', max: 255 },
];

// Al registrar en mostrador se le crea la cuenta web: el usuario y una contraseña temporal
// los genera el sistema y se muestran para entregárselos al cliente
const CAMPOS_CREAR: CampoForm[] = [
  ...CAMPOS,
  { nombre: 'crear_cuenta', etiqueta: 'Crear su cuenta web (usuario y contraseña temporal)', tipo: 'checkbox',
    porDefecto: true, soloCrear: true },
];

@Component({
  imports: [FormsModule, MatTableModule, MatIconModule, MatPaginatorModule, MatTooltipModule],
  selector: 'app-dueno-component',
  styleUrl: './dueno-component.css',
  templateUrl: './dueno-component.html',
})
export class DuenoComponent implements OnInit {
  readonly srv = inject(DuenoService);
  private readonly ui = inject(UiService);
  private readonly router = inject(Router);
  private readonly srvAuth = inject(AuthService);
  // El veterinario solo consulta
  readonly puedeEditar = computed(() => this.srvAuth.tieneRol(...PERSONAL));

  readonly esActivo = esActivo;
  readonly columnas = ['nombre_completo', 'cedula', 'telefono', 'correo', 'username', 'botonera'];
  filtro = { nombre_completo: '', cedula: '', telefono: '' };
  size = 10;
  pagina = 0;

  readonly datos = computed(() => this.srv.lista.value()?.data ?? []);
  readonly total = computed(() => this.srv.lista.value()?.pagination?.total ?? 0);

  ngOnInit(): void {
    this.buscar();
  }

  buscar(pagina = 0) {
    this.pagina = pagina;
    this.srv.filtrar(this.filtro, pagina * this.size, this.size);
  }

  cambiarPagina(e: PageEvent) {
    this.size = e.pageSize;
    this.buscar(e.pageIndex);
  }

  limpiar() {
    this.filtro = { nombre_completo: '', cedula: '', telefono: '' };
    this.buscar();
  }

  nuevo() {
    this.ui.formulario('Nuevo dueño', CAMPOS_CREAR).subscribe((d) => d && this.guardar(d));
  }

  editar(item: DuenoModel) {
    this.ui.formulario('Editar dueño', CAMPOS, item).subscribe((d) => d && this.guardar(d, item.id));
  }

  eliminar(item: DuenoModel) {
    this.ui.confirmar(`¿Eliminar a ${item.nombre_completo}? Solo es posible si no tiene mascotas.`).subscribe((ok) => {
      if (!ok) {
        return;
      }
      this.srv.eliminar(item.id!).subscribe({
        next: () => {
          this.ui.exito('Dueño eliminado');
          this.srv.recargar();
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  verMascotas(item: DuenoModel) {
    this.router.navigate(['/mascotas'], { queryParams: { dueno_id: item.id } });
  }

  // Cuenta web para un cliente registrado en mostrador que todavía no tiene
  crearCuenta(item: DuenoModel) {
    this.ui.confirmar(`¿Crear la cuenta web de ${item.nombre_completo}? El sistema genera el usuario y una contraseña temporal.`,
      'Sí, crear cuenta').subscribe((ok) => {
      if (!ok) {
        return;
      }
      this.srv.crearCuenta(item.id!).subscribe({
        next: (r) => {
          this.srv.recargar();
          this.ui.credenciales('Cuenta web creada', r.credenciales);
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  // El cliente olvidó su contraseña: se le genera una temporal nueva
  restablecerPassword(item: DuenoModel) {
    this.ui.confirmar(`¿Generar una contraseña temporal nueva para ${item.nombre_completo}? ` +
      'La anterior deja de servir y se cierran sus sesiones abiertas.', 'Sí, generar').subscribe((ok) => {
      if (!ok) {
        return;
      }
      this.srv.restablecerPassword(item.id!).subscribe({
        next: (r) => this.ui.credenciales('Contraseña temporal nueva', r.credenciales),
        error: (e) => this.ui.error(e),
      });
    });
  }

  private guardar(datos: Record<string, any>, id?: number) {
    const peticion = id ? this.srv.actualizar(id, datos) : this.srv.crear(datos);
    peticion.subscribe({
      next: (r: any) => {
        this.srv.recargar();
        if (r?.credenciales) {
          this.ui.credenciales('Dueño registrado con cuenta web', r.credenciales);
        } else {
          this.ui.exito(id ? 'Dueño actualizado' : 'Dueño registrado');
        }
      },
      error: (e) => this.ui.error(e),
    });
  }
}
