# Suplos Licitaciones

Sistema de gestion de licitaciones. Permite crear, editar, consultar y exportar ofertas con carga de documentos adjuntos.

## Stack

- **Backend:** PHP 8.2+ con Eloquent ORM (illuminate/database), arquitectura MVC propia sin frameworks
- **Frontend:** Vue 3 + TypeScript + Vite + TailwindCSS 4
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

El script crea la base `suplos_licitaciones` con las tablas `actividades` (~49k registros UNSPSC), `ofertas` y `ofertas_documentos`.

Si las credenciales de tu MySQL son distintas a `root` sin password, editar `backend/config/database.php`.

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

El frontend queda en `http://localhost:5173` y apunta al backend en `http://localhost:8080` via proxy configurado en `vite.config.ts`.

Si el backend corre en otro puerto, ajustar `frontend/.env`:

```
VITE_API_URL=http://localhost:TU_PUERTO/api
```

## Funcionalidades

- CRUD completo de ofertas con generacion automatica de consecutivo `PO-0001-25`
- Busqueda y filtrado por consecutivo, objeto y descripcion
- Carga de documentos PDF/ZIP (max 10MB) con validacion MIME
- Exportacion a Excel
- Validaciones en frontend y backend