# Billiard Tournament Management System

Plain PHP 8.1+, MySQL 8, and Bootstrap 5 tournament manager for a local billiards club.

## Setup

1. Install XAMPP or Laragon.
2. Start Apache and MySQL.
3. Copy or keep this folder as `billiard-tms` under your web root, such as `C:\xampp\htdocs\billiard-tms`.
4. Import `sql/install.sql` using phpMyAdmin or the MySQL CLI.
5. Check database credentials in `includes/config.php`.
6. Open `http://localhost/billiard-tms`.
7. Login with `admin@billiard.com` / `password123`.

## Sample Accounts

- `admin@billiard.com` / `password123`
- `admin2@billiard.com` / `password123`
- `director1@billiard.com` / `password123`
- `director2@billiard.com` / `password123`
- `director3@billiard.com` / `password123`
- `scorekeeper@billiard.com` / `password123`
- `player1@billiard.com` through `player8@billiard.com` / `password123`

## Notes

- FargoRate is mocked with local `fargo_rating` and `handicap` fields.
- Live scores use JavaScript polling every 10 seconds.
- Bootstrap is loaded from CDN; cache it locally if the machine will never be online.
