# Task Management Application

## Features
- Task CRUD operations
- Filter tasks by status
- Pagination
- Soft deletes
- RESTful API
- Vue.js frontend

## Prerequisites
- PHP 8.1+
- Composer
- Node.js & npm
- MySQL/PostgreSQL

## Setup Instructions
1. Clone repository
2. Run `composer install`
3. Copy `.env.example` to `.env`
4. Configure database
5. Run migrations: `php artisan migrate`
6. Run seeders: `php artisan db:seed`
7. Install frontend: `npm install && npm run dev`

## API Documentation
- GET `/api/tasks` - List all tasks
- POST `/api/tasks` - Create task
- etc...