import { Component, computed, inject, OnInit } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatTableModule } from '@angular/material/table';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatTooltipModule } from '@angular/material/tooltip';
import { UsuarioService } from '../../shared/services/usuario-service';
import { UiService } from '../../shared/services/ui-service';
import { UsuarioModel } from '../../shared/models/otros-model';
import { CampoForm } from '../../shared/models/interfaces';
import { esActivo } from '../../shared/helpers/utilidades';

// Los usuarios se crean desde Personal, Veterinarios o Dueños; aquí solo se activan o se cambia la contraseña
const CAMPOS: CampoForm[] = [
  { nombre: 'password', etiqueta: 'Nueva contraseña', tipo: 'password', requerido: true, 
    patron: /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/,
    mensajePatron: 'Entre 8 y 64 caracteres, con mayúscula, minúscula, número y un símbolo (#$@*)',
    ayuda: 'Es temporal: el usuario deberá cambiarla la próxima vez que inicie sesión' },
];

@Component({
  imports: [FormsModule, MatTableModule, MatIconModule, MatPaginatorModule, MatTooltipModule],
  selector: 'app-usuario-component',
  styleUrl: './usuario-component.css',
  templateUrl: './usuario-component.html',
})
export class UsuarioComponent implements OnInit {
  readonly srv = inject(UsuarioService);
  private readonly ui = inject(UiService);

  readonly esActivo = esActivo;
  readonly columnas = ['username', 'rol', 'activo', 'botonera'];
  filtro = { username: '', rol_id: '', activo: '' };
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
    this.filtro = { username: '', rol_id: '', activo: '' };
    this.buscar();
  }

  editar(item: UsuarioModel) {
    this.ui.formulario('Restablecer contraseña', CAMPOS, item).subscribe((d) => d && this.guardar(d, item.id));
  }

  cambiarEstado(item: UsuarioModel) {
    const activo = !esActivo(item.activo);
    this.srv.actualizar(item.id, { activo }).subscribe({
      next: () => {
        this.ui.exito(activo ? 'Cuenta activada' : 'Cuenta desactivada');
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }

  private guardar(datos: Record<string, any>, id?: number) {
    const peticion = this.srv.actualizar(id!, datos);
    peticion.subscribe({
      next: () => {
        this.ui.exito('Contraseña restablecida');
        this.srv.recargar();
      },
      error: (e) => this.ui.error(e),
    });
  }
}
