USE clinica_veterinaria;

UPDATE usuarios
SET debe_cambiar_password = 1,
    tkRef = NULL;
