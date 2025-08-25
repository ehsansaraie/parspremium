# Amanta Admin Panel

A modern Laravel application with Filament admin panel for admin management.

## Features

-   **Admin Management**: Complete CRUD operations for admins
-   **Admin Panel**: Beautiful and responsive admin interface using Filament
-   **Admin Statistics**: Dashboard with admin overview statistics
-   **Modern UI**: Clean and professional design
-   **Security**: Built-in authentication and authorization

## Requirements

-   PHP 8.1 or higher
-   Laravel 11
-   MySQL/PostgreSQL
-   Node.js & NPM

## Installation

1. **Clone the repository**

    ```bash
    git clone <repository-url>
    cd Amanta
    ```

2. **Install PHP dependencies**

    ```bash
    composer install
    ```

3. **Install Node.js dependencies**

    ```bash
    npm install
    ```

4. **Environment setup**

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

5. **Database setup**

    ```bash
    php artisan migrate
    php artisan db:seed
    ```

6. **Build assets**

    ```bash
    npm run build
    ```

7. **Create admin user**

    ```bash
    php artisan make:filament-user
    ```

## Usage

### Accessing the Admin Panel

1. Start your local server:

    ```bash
    php artisan serve
    ```

2. Navigate to: `http://localhost:8000/admin`

3. Login with the credentials you created using `make:filament-user`

### Admin Panel Features

-   **Dashboard**: Overview of admin statistics
-   **Admin Management**:
    -   View all admins
    -   Create new admins
    -   Edit existing admins
    -   Delete admins
    -   Filter and search admins
    -   Bulk actions

### Admin Management

The admin panel provides comprehensive admin management capabilities:

-   **Admin List**: View all admins with search and filtering
-   **Admin Creation**: Add new admins with email, name, and super admin privileges
-   **Admin Editing**: Modify admin information and permissions
-   **Admin Deletion**: Remove admins from the system
-   **Super Admin Toggle**: Grant or revoke super admin privileges

## File Structure

```
Amanta/
├── app/
│   ├── Filament/
│   │   ├── Resources/
│   │   │   └── UserResource.php
│   │   └── Widgets/
│   │       └── UsersOverview.php
│   ├── Models/
│   │   └── User.php
│   └── Providers/
│       └── Filament/
│           └── AdminPanelProvider.php
├── resources/
│   ├── css/
│   │   └── app.css
│   └── lang/
│       └── fa/
│           └── filament.php
├── public/
│   └── build/
└── tailwind.config.js
```

## Configuration

### Admin Panel Configuration

The admin panel is configured in `app/Providers/Filament/AdminPanelProvider.php`:

-   Panel ID: `admin`
-   Path: `/admin`
-   Brand: "Amanta Admin Panel"
-   Navigation Groups: "Admin Management", "System Settings"

### User Model

The User model includes:

-   Name
-   Email
-   Password
-   Super Admin flag (`is_admin`)

## Development

### Adding New Resources

To add new resources to the admin panel:

```bash
php artisan make:filament-resource YourModel
```

### Creating Widgets

To create new widgets:

```bash
php artisan make:filament-widget YourWidget
```

### Customizing Styles

The project uses Tailwind CSS. Modify `resources/css/app.css` for custom styles.

## Security

-   All admin routes are protected by authentication
-   Passwords are hashed using Laravel's built-in hashing
-   CSRF protection enabled
-   Session security configured

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Submit a pull request

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Support

For support, please contact the development team or create an issue in the repository.
