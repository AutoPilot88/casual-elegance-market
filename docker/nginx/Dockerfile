FROM node:22-alpine AS shop
WORKDIR /app
COPY shop/package*.json ./
RUN npm ci || npm install
COPY shop/ ./
RUN npm run build

FROM nginx:1.27-alpine
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=shop /app/dist /var/www/shop
