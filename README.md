# Suplos Licitaciones

Sistema de gestion de licitaciones.

## Stack

- **Backend:** PHP 8.2+ con Eloquent ORM
- **Frontend:** Vue 3 + TypeScript + Vite + TailwindCSS 4 (Omiti Bootstrap 5.2 para dar una mejor visual del proyecto)
- **Base de datos:** MySQL 8.0
- **Exportacion:** PhpSpreadsheet (Excel)

## Estructura

```
SuplosLicitacion/
├── backend/
│   ├── config/database.php
│   ├── controllers/OfertaController.php
│   ├── models/
│   │   ├── Actividad.php
│   │   ├── Oferta.php
│   │   └── OfertaDocumento.php
│   ├── public/index.php
│   ├── uploads/
│   └── vendor/
├── bd/
│   └── suplos_licitaciones.sql
├── frontend/
│   ├── src/
│   │   ├── api.ts
│   │   ├── App.vue
│   │   ├── main.ts
│   │   ├── components/
│   │   ├── router/
│   │   └── views/
│   ├── package.json
│   └── vite.config.ts
└── README.md
```

## Requisitos

- PHP 8.2+ con extensiones: `pdo`, `pdo_mysql`, `mbstring`
- Composer
- Node.js 22+ y npm
- MySQL 8.0

## Instalacion

### 1. Base de datos

Ejecutar el script `bd/suplos_licitaciones.sql` en MySQL Workbench o desde la terminal:

```bash
mysql -u root -p < bd/suplos_licitaciones.sql
```
Ejecuta los scripts de las tablas solicitadas con la informacion corresppondiente 

### 2. Backend

```bash
cd backend
composer install
```

Levantar el servidor de desarrollo:

```bash
cd backend/public
php -S localhost:8080
```

### 3. Frontend

```bash
cd frontend
npm install
npm run dev
```

```
VITE_API_URL=http://localhost:8080/api
```