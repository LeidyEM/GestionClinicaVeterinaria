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

const USUARIO: CampoForm = { nombre: 'username', etiqueta: 'Usuario', tipo: 'text', requerido: true,
  patron: /^[a-z0-9]{8,16}$/, mensajePatron: 'Entre 8 y 16 letras minúsculas o números', ayuda: 'Para iniciar sesión' };
const PASSWORD: CampoForm = { nombre: 'password', etiqueta: 'Contraseña', tipo: 'password', requerido: true,
  patron: /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/,
  mensajePatron: 'Entre 8 y 64 caracteres, con mayúscula, minúscula, número y un símbolo (#$@*)' };

// Usuario y contraseña opcionales: si se llenan, el dueño puede entrar a la web o la app
const CAMPOS_CREAR: CampoForm[] = [
  ...CAMPOS,
  { ...USUARIO, requerido: false, soloCrear: true, ayuda: 'Opcional: para que el cliente use la web o la app' },
  { ...PASSWORD, requerido: false, soloCrear: true },
];

// Para crear la cuenta de un dueño registrado en mostrador
const CAMPOS_CUENTA: CampoForm[] = [USUARIO, PASSWORD];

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

  // Cuenta para la web o la app de un cliente registrado en mostrador
  crearCuenta(item: DuenoModel) {
    this.ui.formulario(`Cuenta web para ${item.nombre_completo}`, CAMPOS_CUENTA).subscribe((d) => {
      if (!d) {
        return;
      }
      this.srv.crearCuenta(item.id!, { username: d['username'], password: d['password'] }).subscribe({
        next: () => {
          this.ui.exito('Cuenta creada');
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
        this.ui.exito(id ? 'Dueño actualizado' : 'Dueño registrado');
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }
}
