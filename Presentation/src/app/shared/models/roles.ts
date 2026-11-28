// Mismos nombres que la tabla roles
export enum Roles {
    Admin = 'Administrador',
    Recepcion = 'Recepcionista',
    Veterinario = 'Veterinario',
    Cliente = 'Cliente',
}

export const PERSONAL = [Roles.Admin, Roles.Recepcion];
export const TODOS = [Roles.Admin, Roles.Recepcion, Roles.Veterinario, Roles.Cliente];
