# Jazz Music — Project

Local PHP/MySQL project for a small shop (Jazz Music).

How to use locally

1. Place the project in your webserver document root (e.g., XAMPP `htdocs/projectforme`).
2. Create a MySQL database named `jazz_music_db` and import `schema.sql` or run `insert_products.php` to populate sample data.
3. Configure database credentials in `connect.php` if needed.
4. Start the server and visit `/home.php`.

Git

To push to GitHub after I initialize locally, run:

```bash
# replace <remote-url> with your repo URL
git remote add origin <remote-url>
git branch -M main
git push -u origin main
```

If you want me to push to GitHub for you, provide the repository URL (HTTPS or SSH) or give me permission to create a repo using your GitHub CLI credentials.