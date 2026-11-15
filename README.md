# sbom.ro

[sbom.ro](https://www.sbom.ro/)

## 🌐 Features

- Upload a JSON file, including a JSON-format SBOM, to view its formatted content.
- Reports invalid JSON and file upload errors.
- Processes uploads without permanently saving files to the website.

## 🚀 Installation
Clone the repository:
```
git clone https://github.com/mihaimoga/sbom.ro.git
```
Navigate to the project folder and start a PHP development server:
```
php -S localhost:8000
```
Open http://localhost:8000/index.php in your browser. PHP 7.3 or later is required.
On Apache hosting, `.htaccess` selects `index.php` as the default page.
File sizes are subject to PHP's `upload_max_filesize` and `post_max_size` settings.
Integers beyond PHP's integer range are displayed as strings to avoid precision loss.

## 🛠 Tech Stack

- HTML5 / CSS3
- PHP
- Hosting: [name.com](https://www.name.com/)

## 🤝 Contributing
Pull requests are welcome! For major changes, please open an issue first to discuss what you would like to change.

## 📄 License
This project is licensed under the MIT License.
