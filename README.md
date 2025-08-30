# Cosmetics Store Management System

A web-based inventory management system for cosmetics stores built with PHP, HTML, CSS, and MySQL.

## Features

### User Roles
- **Users**: Can access Dashboard, Add Item, and Daily Issue/Load pages
- **Managers**: Full access to all pages including Transactions and Summary

### Pages
1. **Dashboard**: Overview of all items with search functionality
2. **Add Item**: Add new cosmetics items with name, quantity, price, and image upload
3. **Daily Issue/Load**: Manage daily stock transactions (issue and load quantities)
4. **Transactions**: View and filter transaction history with PDF download
5. **Summary**: Complete inventory overview with statistics and PDF export

## Setup Instructions

### Prerequisites
- XAMPP or WAMP server with PHP and MySQL
- Web browser

### Installation Steps

1. **Place files in web server directory**
   - Copy all files to your XAMPP/WAMP `htdocs` directory (e.g., `c:/xampp/htdocs/cosmetics_store`)

2. **Create MySQL database**
   - Open phpMyAdmin or MySQL command line
   - Create a database named `cosmetics_store`

3. **Configure database connection**
   - Edit `db/database.php` if your MySQL credentials are different:
   ```php
   $host = 'localhost';
   $db = 'cosmetics_store';
   $user = 'root';
   $pass = ''; // Your MySQL password
   ```

4. **Run database setup**
   - Open your browser and navigate to:
   ```
   http://localhost/cosmetics_store/setup_database.php
   ```
   - This will create all necessary tables and sample users

5. **Access the application**
   - Go to: `http://localhost/cosmetics_store/`
   - Login with one of the sample accounts:
     - User: `user1` / Password: `user123`
     - Manager: `manager1` / Password: `manager123`

## File Structure

```
cosmetics_store/
├── index.php              # Login page
├── setup_database.php     # Database setup script
├── logout.php             # Logout handler
├── db/
│   └── database.php       # Database connection
├── css/
│   └── styles.css         # Stylesheet
├── images/                # Uploaded item images
├── pages/
│   ├── dashboard.php      # Dashboard page
│   ├── add_item.php       # Add new items
│   ├── daily_issue_load.php # Daily transactions
│   ├── transaction.php    # Transaction history
│   ├── summary.php        # Inventory summary
│   ├── download_transactions.php # PDF export for transactions
│   └── download_summary.php      # PDF export for summary
└── README.md              # This file
```

## Usage

1. **Login**: Use the provided credentials to access the system
2. **Add Items**: Navigate to "Add Item" to add new cosmetics products
3. **Manage Stock**: Use "Daily Issue/Load" to update inventory levels
4. **View Reports**: Managers can access "Transactions" and "Summary" for reports
5. **Export Data**: Download PDF reports from the transaction and summary pages

## Security Notes

- Passwords are hashed using PHP's `password_hash()` function
- Session-based authentication
- Role-based access control
- Input validation and sanitization

## Customization

- Modify `css/styles.css` to change the appearance
- Add more user roles by updating the database schema
- Extend functionality by modifying the PHP files

## Troubleshooting

- Ensure MySQL is running
- Check file permissions for the `images` directory (should be writable)
- Verify database connection settings in `db/database.php`
