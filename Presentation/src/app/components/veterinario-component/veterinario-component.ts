import { Component, computed, inject, OnInit } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatTableModule } from '@angular/material/table';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatTooltipModule } from '@angular/material/tooltip';
import { VeterinarioService } from '../../shared/services/veterinario-service';
import { UiService } from '../../shared/services/ui-service';
import { ESPECIALIDADES, MEDICINA_GENERAL, VeterinarioModel } from '../../shared/models/veterinario-model';
import { CampoForm } from '../../shared/models/interfaces';
import { esActivo, CEDULA, MENSAJE_CEDULA } from '../../shared/helpers/utilidades';
import { MatDialog } from '@angular/material/dialog';
import { UsuarioService } from '../../shared/services/usuario-service';
import { FrmAgendaVeterinario } from '../forms/frm-agenda-veterinario/frm-agenda-veterinario';
const CAMPOS: CampoForm[] = [
  { nombre: 'nombre_completo', etiqueta: 'Nombre completo', tipo: 'text', requerido: true, max: 150,
    patron: /^[A-Za-zÑñÁÉÍÓÚáéíóúÜü]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóúÜü]{2,}){1,4}$/, mensajePatron: 'Nombre y apellidos, solo letras' },
  { nombre: 'cedula', etiqueta: 'Cédula', tipo: 'text', requerido: true,
    patron: CEDULA, mensajePatron: MENSAJE_CEDULA, max: 12 },
  { nombre: 'especialidad', etiqueta: 'Especialidad', tipo: 'select', requerido: true,
    opciones: ESPECIALIDADES.map((e) => ({ valor: e, texto: e })), porDefecto: MEDICINA_GENERAL,
    ayuda: 'Las citas sin veterinario elegido se asignan a Medicina General' },
  { nombre: 'telefono', etiqueta: 'Teléfono', tipo: 'text', patron: /^[2-9][0-9]{3}-[0-9]{4}$/, mensajePatron: 'Formato ####-####' },
  { nombre: 'correo', etiqueta: 'Correo', tipo: 'email', requerido: true, max: 120,
    patron: /^[^\s@]+@[^\s@]+\.[^\s@]+$/, mensajePatron: 'Correo inválido' },
  { nombre: 'username', etiqueta: 'Usuario', tipo: 'text', requerido: true, soloCrear: true,
    patron: /^[a-z0-9]{8,16}$/, mensajePatron: 'Entre 8 y 16 letras minúsculas o números', ayuda: 'Para iniciar sesión' },
  { nombre: 'password', etiqueta: 'Contraseña', tipo: 'password', requerido: true, soloCrear: true,
    patron: /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/,
    mensajePatron: 'Entre 8 y 64 caracteres, con mayúscula, minúscula, número y un símbolo (#$@*)' },
];

@Component({
  imports: [FormsModule, MatTableModule, MatIconModule, MatPaginatorModule, MatTooltipModule],
  selector: 'app-veterinario-component',
  styleUrl: './veterinario-component.css',
  templateUrl: './veterinario-component.html',
})
export class VeterinarioComponent implements OnInit {
  readonly srv = inject(VeterinarioService);
  private readonly ui = inject(UiService);
  private readonly srvUsuario = inject(UsuarioService);
  private readonly dialog = inject(MatDialog);

  readonly esActivo = esActivo;
  readonly columnas = ['nombre_completo', 'especialidad', 'telefono', 'correo', 'activo', 'botonera'];
  filtro = { nombre_completo: '', especialidad: '', activo: '' };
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
    this.filtro = { nombre_completo: '', especialidad: '', activo: '' };
    this.buscar();
  }

  nuevo() {
    this.ui.formulario('Nuevo veterinario', CAMPOS).subscribe((d) => d && this.guardar(d));
  }

  editar(item: VeterinarioModel) {
    this.ui.formulario('Editar veterinario', CAMPOS, item).subscribe((d) => d && this.guardar(d, item.id));
  }

  eliminar(item: VeterinarioModel) {
    this.ui.confirmar(`¿Eliminar a ${item.nombre_completo}? Si ya tiene citas, mejor desactive su cuenta.`).subscribe((ok) => {
      if (!ok) {
        return;
      }
      this.srv.eliminar(item.id!).subscribe({
        next: () => {
          this.ui.exito('Veterinario eliminado');
          this.srv.recargar();
        },
        error: (e) => this.ui.error(e),
      });
    });
  }

  // Activa o desactiva la cuenta de usuario (si se desactiva, no puede iniciar sesión)
  cambiarEstado(item: VeterinarioModel) {
    const activo = !esActivo(item.activo);
    this.srvUsuario.actualizar(item.usuario_id!, { activo }).subscribe({
      next: () => {
        this.ui.exito(activo ? 'Cuenta activada' : 'Cuenta desactivada');
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }

  // Horario semanal y ausencias (vacaciones, incapacidades) del veterinario
  agenda(item: VeterinarioModel) {
    this.dialog.open(FrmAgendaVeterinario, {
      width: '95vw',
      maxWidth: '50rem',
      data: { veterinario: item },
    });
  }

  private guardar(datos: Record<string, any>, id?: number) {
    const peticion = id ? this.srv.actualizar(id, datos) : this.srv.crear(datos);
    peticion.subscribe({
      next: () => {
        this.ui.exito(id ? 'Veterinario actualizado' : 'Veterinario registrado. Asígnele su horario con el botón de agenda.');
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }
}
