# TradeHub - Multi-Feature Web Platform

A comprehensive web platform for giftcard trading, cryptocurrency transactions, bill payments, and loan requests with admin management system.

## 🌟 Features

### User Features
- **Giftcard Trading**: Sell giftcards with image upload and rate calculation
- **Cryptocurrency Trading**: Buy and sell crypto with wallet integration
- **Bill Payments**: Pay for airtime, electricity, data, and cable TV
- **Loan Requests**: Apply for loans with document upload
- **Dashboard**: View transaction history and statistics
- **User Authentication**: Secure login/registration system

### Admin Features
- **Transaction Management**: View, approve, reject, and delete all transactions
- **Filtering System**: Filter transactions by type and status
- **Modal Views**: Detailed transaction information in modals
- **Statistics Dashboard**: Overview of all platform activities

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5.3.0
- **Backend**: PHP 8.0+
- **Database**: MySQL
- **Icons**: Font Awesome 6.4.0
- **Color Scheme**: Navy Blue (#000080) and White (#ffffff)

## 📋 Requirements

- PHP 8.0 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- File upload permissions

## 🚀 Installation

### 1. Database Setup

1. Create a MySQL database named `tradehub`
2. Import the database schema:
   ```bash
   mysql -u root -p tradehub < database/schema.sql
   ```

### 2. Configuration

1. Update database connection settings in `config/database.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'tradehub');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

### 3. File Permissions

1. Create upload directories:
   ```bash
   mkdir -p uploads/giftcards
   mkdir -p uploads/crypto
   mkdir -p uploads/loans
   chmod 755 uploads/
   chmod 755 uploads/giftcards/
   chmod 755 uploads/crypto/
   chmod 755 uploads/loans/
   ```

### 4. Web Server Configuration

1. Point your web server to the project directory
2. Ensure PHP has write permissions for uploads
3. Configure maximum file upload size in `php.ini` if needed

## 👤 Default Admin Account

- **Email**: admin@tradehub.com
- **Password**: admin123

## 📁 Project Structure

```
tradehub/
├── admin/                 # Admin panel files
│   ├── index.php         # Main admin dashboard
│   ├── approve.php       # Approve transactions
│   ├── reject.php        # Reject transactions
│   ├── delete.php        # Delete transactions
│   └── fetch_transaction.php # AJAX transaction details
├── auth/                 # Authentication files
│   ├── login.php         # Login page
│   ├── register.php      # Registration page
│   └── logout.php        # Logout handler
├── assets/               # Static assets
│   ├── css/
│   │   └── style.css     # Main stylesheet
│   └── js/
│       └── script.js     # Main JavaScript
├── config/               # Configuration files
│   └── database.php      # Database connection
├── dashboard/            # User dashboard
│   └── index.php         # User dashboard
├── giftcard/             # Giftcard trading
│   └── sell.php          # Sell giftcards
├── includes/             # Shared components
│   ├── header.php        # Page header
│   ├── sidebar.php       # Navigation sidebar
│   └── footer.php        # Page footer
├── uploads/              # File uploads
│   ├── giftcards/        # Giftcard images
│   ├── crypto/           # Crypto screenshots
│   └── loans/            # Loan documents
├── database/             # Database files
│   └── schema.sql        # Database schema
├── index.php             # Main entry point
└── README.md             # This file
```

## 🔧 Database Schema

### Tables
- `users` - User accounts and authentication
- `transactions` - General transaction records
- `giftcards` - Available giftcard types and rates
- `crypto_orders` - Cryptocurrency buy/sell orders
- `bill_payments` - Bill payment records
- `loan_requests` - Loan application records

## 🎨 Design Features

- **Responsive Design**: Works on all device sizes
- **Modern UI**: Clean, professional interface
- **Color Scheme**: Navy Blue (#000080) and White (#ffffff)
- **Bootstrap 5**: Latest Bootstrap framework
- **Font Awesome**: Professional icons throughout

## 🔒 Security Features

- **Password Hashing**: Secure password storage with `password_hash()`
- **SQL Injection Protection**: Prepared statements throughout
- **XSS Protection**: Input sanitization and output escaping
- **Session Management**: Secure session handling
- **File Upload Security**: Type and size validation

## 🚀 Usage

### For Users
1. Register a new account or login
2. Navigate to desired service (Giftcards, Crypto, Bills, Loans)
3. Fill out the required forms
4. Upload necessary documents/images
5. Submit and wait for admin approval

### For Admins
1. Login with admin credentials
2. View all transactions in the dashboard
3. Use filters to find specific transactions
4. Click "View" to see detailed information
5. Approve, reject, or delete transactions as needed

## 🔄 AJAX Features

- **Dynamic Transaction Viewing**: Modal-based transaction details
- **Real-time Filtering**: Filter transactions without page reload
- **Status Updates**: Approve/reject transactions instantly
- **File Upload Preview**: Image preview before upload

## 📱 Responsive Features

- **Mobile-First Design**: Optimized for mobile devices
- **Collapsible Sidebar**: Responsive navigation
- **Touch-Friendly**: Large buttons and touch targets
- **Flexible Layouts**: Adaptive grid system

## 🛡️ Error Handling

- **Form Validation**: Client and server-side validation
- **File Upload Errors**: Proper error messages for uploads
- **Database Errors**: Graceful error handling
- **User Feedback**: Success and error notifications

## 🔧 Customization

### Adding New Giftcard Types
1. Insert new record in `giftcards` table
2. Set appropriate rate and name
3. Set `is_active = 1`

### Modifying Rates
1. Update rates in `giftcards` table
2. Changes apply immediately to new transactions

### Adding New Services
1. Create new table for service data
2. Add corresponding admin management files
3. Update sidebar navigation
4. Add to transaction filtering

## 📞 Support

For technical support or feature requests, please contact the development team.

## 📄 License

This project is proprietary software. All rights reserved.

---

**TradeHub** - Your Complete Financial Services Platform 