
FROM node:24-alpine AS build

WORKDIR /app

RUN corepack enable

COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./
RUN corepack install && pnpm install --frozen-lockfile

COPY . .
RUN pnpm run build

FROM nginx:1.29-alpine
 
COPY nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY nginx/cabeceras-seguridad.conf /etc/nginx/snippets/cabeceras-seguridad.conf
COPY --from=build /app/dist/clinica_veterinaria/browser/ /usr/share/nginx/html/

ENV PORT=80 \
    BUSINESS_URL=http://webnegocio \
    NGINX_ENTRYPOINT_LOCAL_RESOLVERS=1

EXPOSE 80
