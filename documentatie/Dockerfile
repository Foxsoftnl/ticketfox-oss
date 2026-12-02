# Documentatiesite van TicketFox (docs.ticketfox.cloud).
# Bouwen: docker build -t ticketfox-docs documentatie
# Draaien: docker run -p 8080:8080 ticketfox-docs

FROM node:22-alpine AS build
WORKDIR /docs
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

FROM nginxinc/nginx-unprivileged:1.27-alpine
COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /docs/.vitepress/dist /usr/share/nginx/html
EXPOSE 8080
