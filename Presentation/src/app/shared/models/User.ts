export class User {
    id: number;
    username: string;
    rol: string;
    perfil_id: number | null;   // id del veterinario, dueño o personal ligado al usuario indicado
    nombre_completo: string | null;
    debe_cambiar_password: boolean;   // tiene una contraseña temporal que debe cambiar al entrar al sistema

    constructor(usr?: Partial<User>) {
        this.id = usr?.id ?? 0;
        this.username = usr?.username ?? '';
        this.rol = usr?.rol ?? '';
        this.perfil_id = usr?.perfil_id ?? null;
        this.nombre_completo = usr?.nombre_completo ?? null;
        this.debe_cambiar_password = usr?.debe_cambiar_password ?? false;
    }
}
