# OrphanCare Database Migrations

This folder contains SQL migration files used to manage
database structure changes across the development team.

## How to Name a Migration File

Use the following format:

YYYYMMDD_description.sql

Example:

20261229_create_database_migrations.sql

## How to Create a Migration

1. Create a new SQL file inside this folder.
2. Use a date and a short description in its filename.
3. Write the SQL commands for the database changes.
4. Save the file.
5. Push the changes to GitHub.

## How to Execute a Migration

1. Pull the latest changes from GitHub.
2. Open the project in VS Code.
3. Execute the migration using the migration runner.
4. Check whether the migration was successful.

## Important Rules

- Never modify an old migration file that has already been executed.
- Create a new migration file for every new database change.
- Do not execute the same migration more than once.
- Always test migrations on a development database first.