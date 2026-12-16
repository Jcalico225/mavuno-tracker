# Mavuno Tracker

Mavuno Tracker is a small farm produce record sheet. A farmer fills in a web form to record produce from a plot, and each entry is validated and saved to a MySQL database. "Mavuno" is the Swahili word for harvest.

## What it does

1. Shows a data collection form where a farmer enters details of produce such as the plot name, the type of produce, its grade and whether it is organic.
2. Checks the form in the browser with JavaScript before it is sent, so empty or invalid entries are caught early.
3. Sends the form to a PHP script, which saves the record into a MySQL database.
4. Shows a confirmation page once the record has been saved.

## Built with

1. HTML for the page structure
2. CSS for the styling
3. JavaScript for form validation
4. PHP for handling the form and talking to the database
5. MySQL for storing the records

## Files in this project

| File | Purpose |
| --- | --- |
| `index.html` | The data collection form |
| `style.css` | Styling for the form and pages |
| `script.js` | Client-side validation of the form |
| `save.php` | Receives the form data and saves it to the database |
| `success.php` | Confirmation page shown after a successful save |
| `database.sql` | Creates the database and table used by the app |
| `config.sample.php` | Template for the database settings |
| `.gitignore` | Keeps private files such as `config.php` out of the repository |

## How to set it up

You need a local server that runs PHP and MySQL, such as XAMPP.

1. Download or clone this repository:

   ```bash
   git clone https://github.com/Jcalico225/mavuno-tracker.git
   ```

2. Move the `mavuno-tracker` folder into your server's web folder. In XAMPP this is `htdocs`.

3. Start Apache and MySQL from the XAMPP control panel.

4. Open phpMyAdmin at `http://localhost/phpmyadmin`, go to the Import tab, and import `database.sql`. This creates the database and table.

5. In the project folder, make a copy of `config.sample.php` and name it `config.php`.

6. Open `config.php` and fill in your own database details (host, database name, username and password). On a default XAMPP install the username is `root` and the password is empty.

7. Open the app in your browser:

   ```
   http://localhost/mavuno-tracker/
   ```

## Note on config.php

`config.php` holds real database credentials, so it is deliberately not included in this repository. It is listed in `.gitignore` so it is never uploaded by accident. Use `config.sample.php` as the starting point for your own copy.

## Author

Joseph Kahindi, Bachelor of Business Information Technology, The Technical University of Kenya.