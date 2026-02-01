# Copilot Instructions

## General Guidelines
- Use plain PHP (no framework).
- Use PDO with prepared statements for database interactions.
- Follow role-based permission checks and secure coding practices (escape output, check permissions before CRUD operations).

## Project Structure
- Project path: `C:\xampp\htdocs\`
- Directory structure:
  - `admin/`
  - `manager/`
  - `employee/`
  - `auth/`
  - `profile/`
  - `includes/`
  - `uploads/`

## User Roles
- Define user roles: Admin, Manager, Employee.

## Security Practices
- Use `password_hash` for storing passwords securely.
- Save avatar uploads in `uploads/avatar/`.